# SIGIS

**SIGIS** (Sistema Integrado de Gestão de Impacto Social, Produção Social e Doações) é uma aplicação web para organizações sociais gerenciarem todo o ciclo de reaproveitamento de materiais: da entrada de doações até a produção e o direcionamento final para instituições beneficiadas, com emissão de termo de doação e registro de evidências.

```
Entrada de material → Estoque → Produção Social → Doação → Termo + Evidências
```

Projeto desenvolvido como Trabalho de Conclusão de Curso do curso de Análise e Desenvolvimento de Sistemas do **UniSENAI**, para a **GERSC**.

![Dashboard do SIGIS](docs/screenshots/dashboard.jpg)

## Funcionalidades

**Cadastros**
- **Projetos Sociais** — cadastro, edição e exclusão dos projetos mantidos pela organização, vinculados a um grupo de impacto.
- **Grupos de Impacto & Itens** — categorias de materiais (têxteis, plásticos, móveis, eletrônicos, alimentos, higiene, limpeza, material escolar etc.) e seus itens, com unidade, peso unitário, multiplicador de impacto e projeto associado.
- **Instituições Beneficiadas** — cadastro, edição e exclusão (bloqueada quando há doações ou evidências vinculadas), com CNPJ, razão social, responsável e indicação de acolhimento.
- **Origens das Entradas** — de onde vêm os materiais recebidos (indústria, campanha, doação espontânea etc.).

**Operações**
- **Entradas de Materiais** — registro de materiais recebidos, sempre vinculado a um projeto, que alimenta o estoque.
- **Estoque** — saldo atual por item, com estoque mínimo e histórico de movimentações/ajustes.
- **Produção Social** — registro do material consumido, do produto gerado e do resíduo reaproveitado.
- **Direcionamento de Doações** — fluxo em etapas (instituição → itens → confirmação) que baixa o estoque, calcula as vidas impactadas e gera o termo automaticamente.
- **Histórico de Doações** — lista das doações realizadas, com cancelamento de doações lançadas por engano: os itens voltam ao estoque e o termo é removido.
- **Trocas Solidárias** — troca de materiais com parceiros externos: um item sai do estoque e outro entra, na mesma operação.

**Documentos**
- **Termo de Doação** — documento formal pronto para impressão, numerado no padrão `NNN/AAAA` (a sequência reinicia a cada ano).
- **Evidências & Relatórios** — upload de fotos vinculadas a instituições e exportação/visualização de relatórios: projetos, instituições, entradas, produção, doações e vidas impactadas, com filtro por período.

**Administração**
- **Usuários** — cadastro por um Administrador, com senha temporária gerada automaticamente e troca obrigatória no primeiro acesso; perfis **Administrador**, **Gestor** e **Colaborador**, cada um com um recorte diferente de telas liberadas.
- **Auditoria** — log de quem criou, editou ou excluiu o quê, com data e valores antes/depois.
- **Configurações** — dados do termo de doação (regional, cidade, signatário) e o número inicial do termo, editáveis sem mexer em código.

**Painel**
- **Dashboard** com os indicadores de impacto (peso reaproveitado, vidas impactadas, produção por projeto) e filtro por período, mais busca global na barra superior.

## Tecnologias

- PHP 8 procedural, sem framework e sem Composer
- MySQL 8 (acesso via PDO com *prepared statements*)
- Bootstrap 5 e Bootstrap Icons (via CDN), fontes Google Fonts
- Docker / Docker Compose para o ambiente local
- Playwright (Node) para os testes E2E — só em desenvolvimento, não faz parte do runtime da aplicação

## Rodando com Docker (recomendado)

Pré-requisitos: [Docker](https://docs.docker.com/get-docker/) e o plugin Docker Compose.

1. Copie o arquivo de variáveis de ambiente e preencha os valores:

   ```bash
   cp .env.example .env
   ```

2. Suba os containers:

   ```bash
   docker compose up -d --build
   ```

   Isso cria dois containers:
   - `app` — Apache + PHP 8.2 servindo a aplicação em `http://localhost:8080`
   - `db` — MySQL 8.0, inicializado em ordem com `database/schema.sql` (tabelas) e
     `database/import_instituicoes_nn_2026.sql` (as 37 instituições reais). Para
     incluir também 4 instituições fictícias e algumas doações de exemplo (útil
     para testar sem dados reais), defina `SEED_TESTE=1` no `.env` antes de subir.

3. Acesse **http://localhost:8080**. Por padrão o banco não tem nenhum usuário (produção não deve ter uma senha padrão conhecida — tarefa 10.2), então crie o primeiro administrador:

   ```bash
   docker compose exec app php scripts/criar_admin.php "Seu Nome" seu-email@exemplo.com
   ```

   A senha temporária aparece na saída do comando; será exigida a troca no primeiro login.

   Se você subiu com `SEED_TESTE=1` (passo anterior), já existe um usuário de demonstração pronto, sem precisar rodar o comando acima:

   | Email | Senha |
   |---|---|
   | `admin@gersc.org.br` | `gersc123` |

4. Para parar os containers:

   ```bash
   docker compose down
   ```

   Para parar e apagar também os dados do banco (volume `db_data`):

   ```bash
   docker compose down -v
   ```

### Variáveis de ambiente (`.env`)

| Variável | Descrição | Padrão |
|---|---|---|
| `DB_NAME` | Nome do banco de dados | `sigis` |
| `DB_USER` | Usuário do MySQL usado pela aplicação | `sigis` |
| `DB_PASS` | Senha desse usuário | **obrigatória**, sem padrão |
| `DB_ROOT_PASS` | Senha do usuário `root` do MySQL | **obrigatória**, sem padrão |
| `SEED_TESTE` | `1` para incluir instituições/doações fictícias de teste | `0` |

`DB_PASS` e `DB_ROOT_PASS` não têm valor padrão: sem um `.env` preenchido, `docker compose up` falha com uma mensagem pedindo para defini-las. Edite os valores de exemplo do `.env.example` antes de rodar.

O MySQL não expõe mais a porta `3306` no host — a aplicação acessa o banco pela rede interna do Docker. Se precisar acessar de fora (ex.: um cliente MySQL local), crie um `docker-compose.override.yml` (não versionado) só com essa porta.

Os uploads de evidências ficam persistidos em `./uploads`, montado como volume no container `app` — arquivos enviados sobrevivem a rebuilds. O arquivo `database/mysql-charset.cnf` é montado no container do banco para garantir UTF-8 na importação do schema (evita acentuação corrompida).

## Rodando sem Docker

Requisitos: PHP 8+ com extensão `pdo_mysql`, servidor Apache (ou Nginx) e MySQL 8+.

1. Crie o banco, importe o schema e as instituições reais:

   ```bash
   mysql --default-character-set=utf8mb4 -u root -p < database/schema.sql
   mysql --default-character-set=utf8mb4 -u root -p sigis < database/import_instituicoes_nn_2026.sql
   ```

   Para incluir dados fictícios de teste, rode também `database/seed_dados_teste.sql`.

2. Configure as credenciais de uma destas formas (em ordem de prioridade):
   - **`config/db.local.php`** — copie `config/db.local.php.example` para `config/db.local.php` e preencha. Esse arquivo não é versionado e é a opção indicada para hospedagens compartilhadas, onde as variáveis de ambiente não chegam ao PHP.
   - **Variáveis de ambiente** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   - Valores padrão de `config/db.php` (`localhost`, `sigis`, `root`, sem senha).

3. Aponte o document root do servidor web para a raiz do projeto. Os arquivos `.htaccess` de `config/` e `uploads/` precisam ser respeitados pelo Apache (`AllowOverride`).

4. Crie o primeiro administrador — o `schema.sql` não traz nenhum usuário por padrão:

   ```bash
   php scripts/criar_admin.php "Seu Nome" seu-email@exemplo.com
   ```

Por não ter etapa de build nem dependências externas, a publicação em hospedagem compartilhada é feita copiando os arquivos por FTP, importando o schema pelo phpMyAdmin e rodando o passo 4 acima por SSH (se disponível) ou localmente contra o banco remoto.

## Testes

- **Unitários e de integração** (`tests/run.php`, PHP puro): `php tests/run.php` — cobre regras de negócio (cálculo de vidas, numeração do termo, validação de CNPJ, matriz de permissões) e um teste de integração do estoque contra um banco descartável.
- **E2E** (`tests/e2e/`, Playwright/Node — só em desenvolvimento): ver `tests/e2e/README.md`, cobre os 6 cenários principais do fluxo (entrada, produção, doação, cálculo das vidas, termo e dashboard).
- **CI**: `.github/workflows/ci.yml` roda `php -l` em todos os `.php` e os testes unitários/integração a cada push/PR.
- Resultados e histórico em [`docs/testes.md`](docs/testes.md).

## Banco de dados

| Arquivo | Uso |
|---|---|
| `database/schema.sql` | Estrutura completa e carga inicial: grupos de impacto, projetos, os 87 itens reais da planilha de controle de doações e instituições de exemplo — **sem nenhum usuário** (ver "Primeiro acesso" acima) |
| `database/seed_dados_teste.sql` | Dados de teste opcionais, incluindo o usuário de demonstração (entradas e doações de exemplo) |
| `database/import_instituicoes_nn_2026.sql` | Importa as instituições reais da planilha "Controle de doações Norte Nordeste 2026" |
| `database/migrate_itens_grupos_nn_2026.sql` | Migração para levar um banco criado com o schema antigo ao estado atual (não é necessária em instalações novas) |
| `database/migrations/` | Alterações incrementais de schema para bancos já existentes (ver `database/migrations/README.md`) |

O diagrama entidade-relacionamento está em [`docs/erd/erd.png`](docs/erd/erd.png) (também em [PDF](docs/erd/erd.pdf)).

## Produção

A instância de referência roda em **hospedagem compartilhada** (sem Docker, sem VPS — decisão registrada em `docs/PLANO-DE-TRABALHO.md`, tarefa 10.1): deploy automático a cada `git push` em `main` (painel da hospedagem → Git, publicando em `public_html`), banco MySQL do próprio plano, credenciais em `config/db.local.php` (não versionado) e HTTPS emitido automaticamente pela hospedagem. Detalhes completos em [`docs/documentacao-tecnica.md`](docs/documentacao-tecnica.md#produção-tarefa-101).

Ao publicar código que muda o schema (qualquer arquivo novo em `database/migrations/`), aplique a migration correspondente no banco de produção **antes ou logo depois do deploy** — o deploy só copia os arquivos `.php`, nunca altera o banco.

### Backup e restauração

`scripts/backup.sh [diretório_destino]` gera um dump do banco (`mysqldump`, comprimido) e um `.tar.gz` de `uploads/`, com retenção de 7 dias (apaga backups com mais de 7 dias no mesmo diretório). Lê as credenciais de `config/db.local.php` se existir, senão das variáveis de ambiente `DB_HOST`/`DB_NAME`/`DB_USER`/`DB_PASS`.

Em produção (shared hosting), agende pelo painel em **Avançado → Cron Jobs** (não há `crontab` de sistema) — exige SSH habilitado na conta. Até agendar, rode manualmente de vez em quando.

Para restaurar:

```bash
# banco de dados
gunzip < backups/sigis_AAAA-MM-DD_HHMMSS.sql.gz | mysql -u root -p sigis

# uploads (evidências)
tar -xzf backups/uploads_AAAA-MM-DD_HHMMSS.tar.gz -C .
```

## Arquitetura

O código é **PHP procedural, de propósito**: a lógica de cada tela fica visível no próprio arquivo, a publicação dispensa Composer e ferramentas de build, e não há dependências de terceiros no servidor. É uma escolha proporcional ao porte do projeto (uma desenvolvedora).

Cada módulo segue o padrão de dois arquivos:

- `X.php` — tela de listagem e formulário (GET), renderiza o HTML.
- `X_salvar.php` — endpoint de gravação (POST): valida, grava no banco e redireciona com uma mensagem *flash*.

Operações que mexem no estoque (entrada, produção, doação e cancelamento de doação) rodam dentro de transação.

### Segurança

- Senhas com hash bcrypt (`password_hash` / `password_verify`) e autenticação por sessão (`require_login()` no topo de cada página).
- Controle de acesso por perfil (`require_perfil()` / `pode()`), com matriz de permissões testada em `tests/run.php`.
- Proteção CSRF em todos os formulários (`csrf_field()` / `csrf_check()`).
- PDO com `ATTR_EMULATE_PREPARES => false` e consultas parametrizadas contra SQL injection.
- Saída HTML escapada pelo helper `e()` contra XSS.
- Upload de evidências restrito a imagens (JPEG, PNG, WebP, GIF), verificado por `mime_content_type`.
- `.htaccess` bloqueia a execução de PHP em `uploads/` e o acesso direto a `config/`.

## Estrutura do projeto

```
assets/         CSS e imagens (logo, favicon)
config/         Conexão com o banco (db.php) e exemplo de override local
database/       Schema, seed de testes, importação e migração
docs/           Documentação técnica, diagrama ER e capturas de tela
includes/       bootstrap.php (sessão + conexão), functions.php (helpers) e layout compartilhado
tests/          Testes unitários/integração (PHP) e E2E (Playwright)
uploads/        Evidências enviadas pelos usuários
*.php           Uma página por funcionalidade (dashboard, projetos, estoque, doacoes...)
```

## Documentação

- [Plano de trabalho até a banca final](docs/PLANO-DE-TRABALHO.md)
- [Documentação técnica](docs/documentacao-tecnica.md) — contexto, arquitetura, modelo de dados, infraestrutura e telas
- [Manual do usuário](docs/manual-usuario.md) — passo a passo de cada tela, por perfil
- [Registro dos testes](docs/testes.md)
- [Capturas de tela](docs/screenshots/)
- [Diagrama ER](docs/erd/erd.pdf)

## Limitações conhecidas

- Bootstrap, ícones e fontes são carregados por CDN: sem acesso à internet o sistema abre sem estilo.
- O backup (`scripts/backup.sh`) ainda não está agendado automaticamente em produção — depende de SSH habilitado na conta da hospedagem; até lá, precisa ser rodado manualmente.
- Validação final com a GERSC (tarefa 10.4 do plano de trabalho) ainda não aconteceu — roteiro pronto em [`docs/testes.md`](docs/testes.md).
