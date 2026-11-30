# SIGIS — Documentação Técnica

> Material de apoio para documentação acadêmica do projeto. Consolida contexto, arquitetura, modelo de dados e infraestrutura em um único documento, pensado para servir de "knowledge" em um Project do Claude.

## 1. Contexto e objetivo

O **SIGIS** (Sistema Integrado de Gestão de Impacto Social, Produção Social e Doações) é uma aplicação web voltada a organizações do terceiro setor que trabalham com **reaproveitamento de materiais**: recebem doações de materiais (tecidos, plásticos, móveis, eletrônicos), os transformam em novos produtos através de projetos sociais, e direcionam o resultado — produtos ou os próprios materiais — a instituições beneficiadas, emitindo termos de doação e registrando evidências fotográficas do processo.

O sistema cobre o ciclo completo:

```
Entrada de material → Estoque → Produção Social → Doação → Termo + Evidências
```

com um dashboard administrativo para acompanhar indicadores de impacto (peso reaproveitado, vidas impactadas, produção por projeto).

![Dashboard administrativo do SIGIS](screenshots/dashboard.jpg)

## 2. Arquitetura

**Stack:** PHP procedural (sem framework, sem Composer) + MySQL 8, front-end server-side renderizado com Bootstrap 5.

Não há camada de API nem SPA — cada tela é um script `.php` que renderiza o HTML diretamente, seguindo o padrão clássico de "1 arquivo por tela".

### Organização de diretórios

```
config/         Conexão com o banco (config/db.php) — lê credenciais de variáveis de ambiente
database/       Schema SQL completo (database/schema.sql)
includes/       bootstrap.php (sessão + conexão), functions.php (helpers), layout compartilhado
assets/         CSS
uploads/        Arquivos enviados pelos usuários (evidências fotográficas)
*.php           Uma página por funcionalidade
```

### Padrão de cada módulo

Cada funcionalidade (ex.: doações) segue o mesmo padrão de dois arquivos:

- `X.php` — tela de listagem/formulário (GET), renderiza HTML.
- `X_salvar.php` — endpoint de gravação (POST), processa o formulário, valida, grava no banco via PDO com *prepared statements*, e redireciona de volta com uma mensagem *flash*.

Autenticação é baseada em sessão PHP (`$_SESSION['user_id']`), verificada pela função `require_login()` (`includes/functions.php`) no topo de cada página protegida.

### Segurança aplicada

- Senhas armazenadas com hash (`password_hash`/bcrypt).
- Acesso ao banco via PDO com `ATTR_EMULATE_PREPARES => false` (queries parametrizadas de verdade, mitigando SQL injection).
- Saída HTML escapada via helper `e()` (`htmlspecialchars`), mitigando XSS.
- Upload de evidências valida `mime_content_type` contra uma lista branca de formatos de imagem antes de mover o arquivo.
- `.htaccess` bloqueia execução de PHP dentro de `uploads/` (evita upload de shell disfarçado de imagem sendo executado pelo servidor).

## 3. Modelo de dados

Diagrama entidade-relacionamento completo (notação pé-de-galinha):

![Diagrama ER do SIGIS](erd/erd.png)

Editável no Lucidchart: **https://lucid.app/lucidchart/26fc2c9b-b127-4077-a1dd-d0a862714a0c/edit** — versão em PDF disponível em [`erd/erd.pdf`](erd/erd.pdf).

### Tabelas principais

| Tabela | Propósito |
|---|---|
| `usuarios` | Login e autoria de registros (quem lançou cada operação) |
| `grupos_impacto` | Categorias de material (Têxteis, Plásticos, Móveis e Madeira, Eletrônicos) |
| `itens` | Itens de material dentro de um grupo, com peso unitário e multiplicador de impacto |
| `projetos` | Projetos sociais mantidos pela organização |
| `instituicoes` | Instituições beneficiadas pelas doações |
| `estoque` | Saldo atual de cada item (1:1 com `itens`) |
| `entradas` | Registro de entrada de materiais (doação recebida) |
| `producoes` | Registro de produção: consome um item de estoque e gera um produto |
| `doacoes` / `doacao_itens` | Cabeçalho de doação + itens doados (relação 1:N) |
| `termos` | Termo de doação formal, vinculado 1:1 a uma doação |
| `evidencias` | Fotos/comprovantes vinculados a uma instituição |

### Relacionamentos-chave

- `itens.grupo_id → grupos_impacto.id`
- `estoque.item_id → itens.id` (1:1 — um saldo por item)
- `entradas.item_id → itens.id`, `entradas.projeto_id → projetos.id`
- `producoes.item_consumido_id → itens.id`, `producoes.projeto_id → projetos.id`
- `doacoes.instituicao_id → instituicoes.id`, `doacoes.projeto_id → projetos.id`
- `doacao_itens.doacao_id → doacoes.id`, `doacao_itens.item_id → itens.id`
- `termos.doacao_id → doacoes.id` (1:1)
- `evidencias.instituicao_id → instituicoes.id`
- Todas as tabelas de operação (`entradas`, `producoes`, `doacoes`) têm `criado_por → usuarios.id` para rastreabilidade de quem lançou o registro.

O **multiplicador de impacto** em `itens` é o mecanismo central de cálculo de indicadores: cada quantidade movimentada (entrada, produção, doação) é ponderada por esse valor para chegar a métricas como "peso equivalente de impacto social".

## 4. Infraestrutura (Docker)

A aplicação roda em dois containers orquestrados via `docker-compose.yml`:

- **`app`** — `php:8.2-apache`, extensões `pdo_mysql`/`mysqli`, serve o código em `http://localhost:8080`.
- **`db`** — `mysql:8.0`, inicializado automaticamente com `database/schema.sql` na primeira subida.

Credenciais e nome do banco vêm de variáveis de ambiente (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, lidas em `config/db.php` via `getenv()`), configuradas em um `.env` local (não versionado). Os uploads de evidências são persistidos via bind mount (`./uploads`), sobrevivendo a rebuilds do container da aplicação; os dados do MySQL persistem em um volume nomeado (`db_data`).

Instruções completas de setup estão no `README.md` do repositório.

### Produção (tarefa 10.1)

A aplicação está em produção em **hospedagem compartilhada (Hostinger)**, não numa VPS com Docker — decisão confirmada pela Ana em 2026-11-30, já em prática desde 10-11/2026:

- **Deploy**: hPanel → Avançado → Git, apontando para o repositório `AnaPauladosReis/sigis-php`, branch `main`, publicando em `public_html`. Todo `git push` em `main` é publicado automaticamente — não há passo manual de deploy nem build (PHP puro, sem Composer).
- **Banco de dados**: MySQL do próprio plano Hostinger, criado via hPanel; schema importado de `database/schema.sql`.
- **Credenciais**: como hospedagem compartilhada não propaga variáveis de ambiente ao PHP-FPM, as credenciais reais ficam em `config/db.local.php` (não versionado, criado manualmente no servidor via File Manager ou SSH), que sobrescreve os valores padrão de `config/db.php`. Ver `config/db.local.php.example`.
- **HTTPS**: certificado emitido e renovado automaticamente pela Hostinger (sem configuração manual de Nginx/Let's Encrypt).
- **Backup**: `scripts/backup.sh` gera um dump do banco (`mysqldump`, comprimido) e um `.tar.gz` de `uploads/`, com retenção de 7 dias. Em produção, precisa ser agendado pelo hPanel em **Avançado → Cron Jobs** (shared hosting não dá acesso a `crontab` de sistema), o que por sua vez exige SSH habilitado na conta — configuração que só a Ana pode confirmar/ativar no painel da Hostinger. Até isso ser agendado, o backup deve ser rodado manualmente.

## 5. Telas do sistema

Capturas de tela de cada módulo, incluindo os modais de cadastro/lançamento.

### Projetos Sociais

![Projetos Sociais](screenshots/projetos.jpg)
![Modal Novo Projeto Social](screenshots/projetos_modal.jpg)

### Grupos de Impacto & Itens

![Grupos de Impacto](screenshots/grupos.jpg)
![Modal Novo item](screenshots/grupos_modal.jpg)

### Instituições Beneficiadas

![Instituições Beneficiadas](screenshots/instituicoes.jpg)
![Modal Nova Instituição](screenshots/instituicoes_modal.jpg)

### Entradas de Materiais

![Entradas de Materiais](screenshots/entradas.jpg)
![Modal Registrar Entrada](screenshots/entradas_modal.jpg)

### Estoque de Itens

![Estoque de Itens](screenshots/estoque.jpg)

### Produção Social

![Produção Social](screenshots/producao.jpg)
![Modal Registrar Produção](screenshots/producao_modal.jpg)

### Direcionamento de Doações

Fluxo em 3 passos (wizard): escolha da instituição, seleção de itens/quantidades e confirmação com geração do termo.

![Passo 1 — Instituição](screenshots/doacoes_passo1.jpg)
![Passo 2 — Itens](screenshots/doacoes_passo2.jpg)
![Passo 3 — Confirmação](screenshots/doacoes_passo3.jpg)

### Termo de Doação

![Termo de Doação](screenshots/termo.jpg)

### Evidências & Relatórios

![Evidências & Relatórios](screenshots/evidencias.jpg)
![Modal Nova Evidência](screenshots/evidencias_modal.jpg)

## 6. Primeiro acesso e login de demonstração (tarefa 10.2)

Desde 2026-11-30, `database/schema.sql` não cria mais nenhum usuário por padrão — produção não deve ter uma senha padrão conhecida. O primeiro administrador é criado com `scripts/criar_admin.php "Nome" email@dominio`, que gera uma senha temporária (exigindo troca no primeiro acesso), igual ao fluxo da tela Usuários.

Para desenvolvimento/demonstração, subir com `SEED_TESTE=1` cria um usuário de teste pronto (ver `database/seed_dados_teste.sql`):

| Email | Senha |
|---|---|
| `admin@gersc.org.br` | `gersc123` |

> Esse usuário só existe com `SEED_TESTE=1` — nunca em produção.

## 7. Bug corrigido: acentuação exibida incorretamente

Durante a primeira rodada de capturas de tela foi observado que caracteres acentuados vindos do banco apareciam corrompidos na interface — ex.: "Eletrônicos" exibido como "EletrÃ´nicos", "Móveis" como "MÃ³veis", "Doação espontânea" como "DoaÃ§Ã£o espontÃ¢nea". Era um caso clássico de *mojibake* por double-encoding: confirmado via `HEX()` no MySQL que o dado gravado na tabela já estava corrompido (não era só um problema de exibição).

**Causa raiz:** o entrypoint oficial do MySQL importa o `database/schema.sql` executando `mysql --defaults-extra-file=... --protocol=socket ...`, sem `--default-character-set`. Sem esse flag, o cliente `mysql` usado no import cai num charset diferente de UTF-8, então cada caractere acentuado (2 bytes em UTF-8) é lido como 2 caracteres Latin-1 e regravado como UTF-8 — duplicando a codificação. Um `SET NAMES utf8mb4;` no topo do `schema.sql` **não resolveu**, porque esse comando afeta a interpretação do servidor, não o charset já aplicado pelo cliente na conexão inicial.

**Correção aplicada:** foi adicionado `database/mysql-charset.cnf`, montado em `/etc/mysql/conf.d/charset.cnf` no container do banco (ver `docker-compose.yml`), forçando `default-character-set=utf8mb4` no `[client]`/`[mysql]` e `character-set-server=utf8mb4` no `[mysqld]`. Isso garante que qualquer invocação do `mysql` dentro do container — incluindo a automática do entrypoint — use UTF-8 corretamente. As telas na seção 5 já refletem o texto corrigido.
