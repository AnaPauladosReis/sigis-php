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
- Proteção CSRF em todos os formulários (`csrf_field()` gera o token, `csrf_check()` valida no POST).
- Bloqueio temporário de login após tentativas seguidas com a mesma combinação e-mail/IP (`login_tentativas`, RNF002).
- Upload de evidências valida `mime_content_type` contra uma lista branca de formatos de imagem antes de mover o arquivo.
- `.htaccess` bloqueia execução de PHP dentro de `uploads/` (evita upload de shell disfarçado de imagem sendo executado pelo servidor).

### Por que PHP procedural, e não React + Node

Decisão de arquitetura deliberada, não uma limitação técnica. Critérios:

- **Porte do projeto**: uma única desenvolvedora, cerca de 30 telas, sem necessidade de API pública nem de app mobile nativo — uma SPA com API separada adicionaria uma camada de indireção (serialização JSON, estado no cliente, build step) sem benefício correspondente.
- **Hospedagem**: o público-alvo (GERSC e organizações similares) tipicamente usa hospedagem compartilhada, sem acesso a Node.js em produção nem orçamento para uma VPS dedicada. PHP procedural roda em qualquer hospedagem compartilhada com PHP, sem build nem processo Node persistente.
- **Manutenibilidade por quem não é especialista**: a lógica de cada tela fica visível e sequencial no próprio arquivo (sem contexto de API + componente + estado espalhado em 3 camadas), o que importa num projeto que pode ser mantido no futuro por alguém da própria organização, não necessariamente um dev React/Node sênior.
- **Sem build, sem dependências de terceiros em produção**: `git push` já é o deploy (ver seção "Produção" abaixo). Um front-end separado exigiria um pipeline de build e hospedagem própria (ou de arquivos estáticos), multiplicando a superfície de infraestrutura para um ganho de UX que este domínio (telas de formulário e tabela, baixa interatividade) não demanda.

O custo reconhecido dessa escolha: navegação com reload de página completo (sem SPA), e toda regra de autorização precisa ser checada em cada arquivo `.php` individualmente (mitigado por `require_perfil()` centralizando a checagem, mas ainda é por arquivo, não por rota declarativa).

### Perfis e permissões

Três perfis (`usuarios.perfil`): **Administrador**, **Gestor**, **Colaborador**. A matriz vem de `permissoes_matriz()` em `includes/regras.php` e é aplicada por `require_perfil($acao)` no topo de cada página restrita; uma ação que não está na matriz libera qualquer perfil logado (ex.: dashboard, relatórios, consultas).

| Ação da matriz | Telas cobertas | Administrador | Gestor | Colaborador |
|---|---|:---:|:---:|:---:|
| `operacoes` | Entradas de Materiais, Produção Social, Trocas Solidárias, lançar Evidências | ✅ | ❌ | ✅ |
| `cadastros` | Projetos Sociais, Instituições Beneficiadas, Origens das Entradas | ✅ | ❌ | ✅ |
| `itens` | Grupos de Impacto & Itens, ajuste/mínimo de Estoque | ✅ | ❌ | ❌ |
| `doacoes` | Direcionamento de Doações, Histórico (incl. cancelar) | ✅ | ❌ | ❌ |
| `admin` | Usuários, Auditoria, Configurações | ✅ | ❌ | ❌ |
| *(fora da matriz)* | Dashboard, Estoque (consulta), Evidências (consulta), Termo, Relatórios, Movimentações, Busca, Meu Perfil | ✅ | ✅ | ✅ |

Testada em `tests/run.php` (seção "Matriz de permissões por perfil", tarefa 3.1/9.2).

## 3. Modelo de dados

Diagrama entidade-relacionamento completo (notação pé-de-galinha), com as 16 tabelas atuais:

![Diagrama ER do SIGIS](erd/erd.png)

Editável no Lucidchart: **https://lucid.app/lucidchart/e4a927e7-ed2c-4090-ad5a-ab889f8f1c58/edit** — versão em PDF disponível em [`erd/erd.pdf`](erd/erd.pdf).

> Histórico: a versão original (`26fc2c9b-...`, 2026-09-06) tinha 11 tabelas; a de 2026-11-30 (`c39b2c15-...`, tarefa 10.3) foi para 16, acrescentando `login_tentativas`, `origens`, `movimentacoes` e `auditoria`; a atual (`e4a927e7-...`, 2026-12-01) vai para 18, acrescentando `configuracoes` e `trocas` (tarefas 8.1 e 8.2).

### Tabelas principais

18 tabelas ao todo. Atualizado em 2026-11-30/12-01 (tarefas 10.3, 8.1 e 8.2) — ver `database/migrations/` para o histórico incremental de cada uma.

| Tabela | Propósito |
|---|---|
| `usuarios` | Login (e-mail/senha com hash), perfil (`Administrador`/`Gestor`/`Colaborador`), ativação e flag de troca de senha obrigatória |
| `login_tentativas` | Tentativas de login por e-mail/IP, para bloqueio temporário após falhas seguidas (RNF002) |
| `grupos_impacto` | Categorias de material (têxteis, plásticos, móveis, eletrônicos, alimentos, higiene, limpeza, material escolar etc.) |
| `itens` | Itens de material dentro de um grupo, com unidade, peso unitário, multiplicador de impacto e projeto associado |
| `projetos` | Projetos sociais mantidos pela organização |
| `instituicoes` | Instituições beneficiadas pelas doações |
| `origens` | Origem de uma entrada de material (indústria, campanha, doação espontânea etc.), cadastro próprio desde a tarefa 4.6 |
| `estoque` | Saldo atual de cada item (1:1 com `itens`), com estoque mínimo opcional |
| `entradas` | Registro de entrada de materiais, sempre vinculado a um projeto e a uma origem |
| `producoes` | Produção social: consome um item do estoque e gera outro item já cadastrado, mais resíduo reaproveitado |
| `movimentacoes` | Histórico unificado de toda movimentação de estoque (entrada, produção, doação, ajuste), com saldo resultante após cada uma |
| `doacoes` / `doacao_itens` | Cabeçalho da doação + itens doados (1:N), cada item com seu próprio projeto e vidas impactadas |
| `termos` | Termo de doação formal, vinculado 1:1 a uma doação, numerado `NNN/AAAA` |
| `evidencias` | Fotos/documentos vinculados a uma instituição e, opcionalmente, a uma doação específica |
| `configuracoes` | Pares chave/valor editáveis pela tela Configurações (dados do termo, número inicial), tarefa 8.1 |
| `trocas` | Trocas solidárias com parceiros externos: um item sai do estoque e outro entra, tarefa 8.2 |
| `auditoria` | Log de criação/edição/exclusão em qualquer entidade, com estado antes/depois em JSON (RF020) |

### Relacionamentos-chave

- `itens.grupo_id → grupos_impacto.id`, `itens.projeto_id → projetos.id`
- `estoque.item_id → itens.id` (1:1 — um saldo por item)
- `entradas.item_id → itens.id`, `entradas.projeto_id → projetos.id`, `entradas.origem_id → origens.id`
- `producoes.item_consumido_id → itens.id`, `producoes.item_gerado_id → itens.id`, `producoes.projeto_id → projetos.id`
- `movimentacoes.item_id → itens.id`, `movimentacoes.usuario_id → usuarios.id` (`ref_tipo`/`ref_id` apontam de volta para a entrada/produção/doação de origem, sem FK física — ver próxima seção)
- `doacoes.instituicao_id → instituicoes.id`, `doacoes.projeto_id → projetos.id`
- `doacao_itens.doacao_id → doacoes.id`, `doacao_itens.item_id → itens.id`, `doacao_itens.projeto_id → projetos.id`
- `termos.doacao_id → doacoes.id` (1:1)
- `evidencias.instituicao_id → instituicoes.id`, `evidencias.doacao_id → doacoes.id` (opcional), `evidencias.enviado_por → usuarios.id`
- `trocas.item_entregue_id → itens.id`, `trocas.item_recebido_id → itens.id`, `trocas.usuario_id → usuarios.id`
- `auditoria.usuario_id → usuarios.id`
- `configuracoes` não tem FK — é só chave/valor, sem relacionamento com outras tabelas.
- Todas as tabelas de operação (`entradas`, `producoes`, `doacoes`) têm `criado_por → usuarios.id` para rastreabilidade de quem lançou o registro.

O **multiplicador de impacto** em `itens` é o mecanismo central de cálculo de indicadores: cada quantidade movimentada (entrada, produção, doação) é ponderada por esse valor para chegar a métricas como "peso equivalente de impacto social".

### Fluxo de estoque e histórico de movimentações

Toda alteração de saldo passa por uma única função, `estoque_movimentar()` (`includes/estoque.php`), chamada a partir de cada tela de operação — nunca um `UPDATE estoque` direto:

```
entradas_salvar.php     → estoque_movimentar(..., +quantidade, 'entrada')
producao_salvar.php     → estoque_movimentar(..., -qtd_consumida,   'producao_consumo')
                         → estoque_movimentar(..., +qtd_gerada,     'producao_gerado')
doacoes.php (confirmar) → estoque_movimentar(..., -quantidade, 'doacao')
doacoes_cancelar.php    → estoque_movimentar(..., +quantidade, 'ajuste', 'doacao_cancelada')
estoque_ajustar.php     → estoque_movimentar(..., ±delta,      'ajuste')
trocas_salvar.php       → estoque_movimentar(..., -qtd_entregue, 'troca')
                         → estoque_movimentar(..., +qtd_recebida, 'troca')
```

Garantias da função:

- **Saldo nunca fica negativo** (RN015): o `UPDATE` checa `saldo + delta >= 0` na própria query (`WHERE saldo + ? >= 0`), não numa leitura anterior — evita a corrida entre ler o saldo e gravar o nono, caso duas operações concorrentes mexam no mesmo item. Se a condição falhar, `rowCount() === 0` e a função lança `RuntimeException`, revertida pela transação da tela chamadora.
- **Toda movimentação é logada em `movimentacoes`**, com o `saldo_apos` (saldo já atualizado) e o usuário autor — histórico completo e auditável, não só o saldo final.
- **Tipos usados**: `entrada`, `producao_consumo`, `producao_gerado`, `doacao`, `ajuste` (este último cobre tanto ajustes manuais quanto reversões, como o cancelamento de uma doação) e `troca` (tarefa 8.2 — as duas pontas de uma troca solidária, uma negativa e uma positiva).
- Testada em `tests/run.php` ("Integração: saldo de estoque nunca fica negativo").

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
![Relatório gerencial — Projetos Sociais](screenshots/relatorio_projetos.jpg)

### Origens das Entradas (tarefa 4.6)

![Origens das Entradas](screenshots/origens.jpg)

### Histórico de Doações (tarefa 5.4)

![Histórico de Doações](screenshots/doacoes_historico.jpg)

### Histórico de Movimentações (tarefa 5.4)

![Histórico de Movimentações](screenshots/movimentacoes.jpg)

### Busca global (tarefa 7.5)

![Busca em SIGIS](screenshots/busca.jpg)

### Usuários (tarefa 3.2) e Auditoria (tarefa 6.1)

Telas restritas ao perfil Administrador (`require_perfil('admin')`).

![Usuários](screenshots/usuarios.jpg)
![Auditoria](screenshots/auditoria.jpg)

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

## 8. Bug corrigido: data adiantada em até 3h (timezone)

Descoberto em produção em 2026-11-30, por volta das 21h (horário de Brasília): a data exibida no topo das telas mostrava "01 Dec 2026", um dia à frente.

**Causa raiz:** o código nunca chamava `date_default_timezone_set()`, então toda chamada a `date()`/`time()` usava o timezone padrão do PHP — UTC na hospedagem da Hostinger. Como UTC está 3h à frente de Brasília, qualquer acesso entre 21h e meia-noite (horário local) já via a data do dia seguinte. Isso afetava a data padrão dos formulários (entradas, produção, doações, trocas, evidências), a validação `validar_data()` (rejeita data futura — podia rejeitar a data certa, de hoje, perto da meia-noite) e o filtro "mês atual"/"ano atual" do dashboard.

**Correção aplicada:** `date_default_timezone_set('America/Sao_Paulo')` logo no topo de `config/db.php`, carregado por toda página (via `includes/bootstrap.php`) e pelos scripts de linha de comando. Os timestamps `criado_em` gravados pelo MySQL (`DEFAULT CURRENT_TIMESTAMP`) continuam em UTC — isso não afeta nenhuma regra de negócio, já que são só metadado de auditoria, não as datas de negócio (`data_entrada`, `data_producao`, `data_doacao` etc.), que o usuário sempre escolhe explicitamente no formulário.
