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

**Operações**
- **Entradas de Materiais** — registro de materiais recebidos, que alimenta o estoque.
- **Estoque** — saldo atual por item, com estoque mínimo.
- **Produção Social** — registro do material consumido, do produto gerado e do resíduo.
- **Direcionamento de Doações** — fluxo em etapas (instituição → itens → confirmação) que baixa o estoque e gera o termo automaticamente.
- **Histórico de Doações** — lista das doações realizadas, com cancelamento de doações lançadas por engano: os itens voltam ao estoque e o termo é removido.

**Documentos**
- **Termo de Doação** — documento formal pronto para impressão, numerado no padrão `NNN/AAAA` (a sequência reinicia a cada ano).
- **Evidências & Relatórios** — upload de fotos vinculadas a instituições e exportação de relatórios em CSV: projetos, instituições, entradas, produção, doações e vidas impactadas.

**Painel**
- **Dashboard** com os indicadores de impacto (peso reaproveitado, vidas impactadas, produção por projeto).

## Tecnologias

- PHP 8 procedural, sem framework e sem Composer
- MySQL 8 (acesso via PDO com *prepared statements*)
- Bootstrap 5 e Bootstrap Icons (via CDN), fontes Google Fonts
- Docker / Docker Compose para o ambiente local

## Rodando com Docker (recomendado)

Pré-requisitos: [Docker](https://docs.docker.com/get-docker/) e o plugin Docker Compose.

1. Copie o arquivo de variáveis de ambiente:

   ```bash
   cp .env.example .env
   ```

2. Suba os containers:

   ```bash
   docker compose up -d --build
   ```

   Isso cria dois containers:
   - `app` — Apache + PHP 8.2 servindo a aplicação em `http://localhost:8080`
   - `db` — MySQL 8.0 (porta `3306`), inicializado na primeira subida com `database/schema.sql`

3. Acesse **http://localhost:8080** e faça login com o usuário de demonstração:

   | Email | Senha |
   |---|---|
   | `admin@gersc.org.br` | `gersc123` |

   > Troque essa senha antes de usar o sistema com dados reais.

4. (Opcional) Carregue dados de teste — entradas de estoque e algumas doações de exemplo — para experimentar o fluxo de doação:

   ```bash
   docker compose exec -T db sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" sigis' < database/seed_dados_teste.sql
   ```

   Execute apenas uma vez: rodar de novo duplica os registros.

5. Para parar os containers:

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
| `DB_PASS` | Senha desse usuário | `sigis` |
| `DB_ROOT_PASS` | Senha do usuário `root` do MySQL | `root` |

Os uploads de evidências ficam persistidos em `./uploads`, montado como volume no container `app` — arquivos enviados sobrevivem a rebuilds. O arquivo `database/mysql-charset.cnf` é montado no container do banco para garantir UTF-8 na importação do schema (evita acentuação corrompida).

## Rodando sem Docker

Requisitos: PHP 8+ com extensão `pdo_mysql`, servidor Apache (ou Nginx) e MySQL 8+.

1. Crie o banco e importe o schema:

   ```bash
   mysql --default-character-set=utf8mb4 -u root -p < database/schema.sql
   ```

2. Configure as credenciais de uma destas formas (em ordem de prioridade):
   - **`config/db.local.php`** — copie `config/db.local.php.example` para `config/db.local.php` e preencha. Esse arquivo não é versionado e é a opção indicada para hospedagens compartilhadas, onde as variáveis de ambiente não chegam ao PHP.
   - **Variáveis de ambiente** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
   - Valores padrão de `config/db.php` (`localhost`, `sigis`, `root`, sem senha).

3. Aponte o document root do servidor web para a raiz do projeto. Os arquivos `.htaccess` de `config/` e `uploads/` precisam ser respeitados pelo Apache (`AllowOverride`).

Por não ter etapa de build nem dependências externas, a publicação em hospedagem compartilhada é feita copiando os arquivos por FTP e importando o schema pelo phpMyAdmin.

## Banco de dados

| Arquivo | Uso |
|---|---|
| `database/schema.sql` | Estrutura completa e carga inicial: usuário administrador, grupos de impacto, projetos, os 87 itens reais da planilha de controle de doações e instituições de exemplo |
| `database/seed_dados_teste.sql` | Dados de teste opcionais (entradas e doações de exemplo) |
| `database/import_instituicoes_nn_2026.sql` | Importa as instituições reais da planilha "Controle de doações Norte Nordeste 2026" |
| `database/migrate_itens_grupos_nn_2026.sql` | Migração para levar um banco criado com o schema antigo ao estado atual (não é necessária em instalações novas) |

O diagrama entidade-relacionamento está em [`docs/erd/erd.png`](docs/erd/erd.png) (também em [PDF](docs/erd/erd.pdf)).

## Arquitetura

O código é **PHP procedural, de propósito**: a lógica de cada tela fica visível no próprio arquivo, a publicação dispensa Composer e ferramentas de build, e não há dependências de terceiros no servidor. É uma escolha proporcional ao porte do projeto (cerca de 2.300 linhas, uma desenvolvedora).

Cada módulo segue o padrão de dois arquivos:

- `X.php` — tela de listagem e formulário (GET), renderiza o HTML.
- `X_salvar.php` — endpoint de gravação (POST): valida, grava no banco e redireciona com uma mensagem *flash*.

Operações que mexem no estoque (entrada, produção, doação e cancelamento de doação) rodam dentro de transação.

### Segurança

- Senhas com hash bcrypt (`password_hash` / `password_verify`) e autenticação por sessão (`require_login()` no topo de cada página).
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
uploads/        Evidências enviadas pelos usuários
*.php           Uma página por funcionalidade (dashboard, projetos, estoque, doacoes...)
```

## Documentação

- [Documentação técnica](docs/documentacao-tecnica.md) — contexto, arquitetura, modelo de dados, infraestrutura e telas
- [Capturas de tela](docs/screenshots/)
- [Diagrama ER](docs/erd/erd.pdf)

## Limitações conhecidas

- Bootstrap, ícones e fontes são carregados por CDN: sem acesso à internet o sistema abre sem estilo.
- Existe apenas o perfil Administrador; ainda não há controle de permissões por perfil.
- Não há testes automatizados.
