# 🚀 Instalação

[← Voltar ao README](../README.md)

Como rodar o SIGIS na sua máquina, com ou sem Docker.

**Neste guia:** [Docker](#-rodando-com-docker-recomendado) · [Sem Docker](#-rodando-sem-docker) · [Primeiro acesso](#-primeiro-acesso) · [Banco de dados](#-banco-de-dados) · [Testes](#-testes) · [Solução de problemas](#-solução-de-problemas)

## 🐳 Rodando com Docker (recomendado)

**Pré-requisitos:** [Docker](https://docs.docker.com/get-docker/) e o plugin Docker Compose.

**1. Crie o `.env` e preencha as senhas:**

```bash
cp .env.example .env
```

**2. Suba os containers:**

```bash
docker compose up -d --build
```

| Container | O que roda |
|---|---|
| `app` | Apache + PHP 8.2, servindo a aplicação em `http://localhost:8080` |
| `db` | MySQL 8.0, inicializado com `database/schema.sql` (estrutura e cadastros base) e `database/import_instituicoes_nn_2026.sql` (as 37 instituições reais) |

Para incluir também 4 instituições fictícias e algumas doações de exemplo, defina `SEED_TESTE=1` no `.env` **antes** do primeiro `up`.

**3. Acesse http://localhost:8080** e crie o primeiro administrador, como em [Primeiro acesso](#-primeiro-acesso).

**4. Para parar:**

```bash
docker compose down      # para os containers
docker compose down -v   # para e apaga também os dados do banco (volume db_data)
```

### Variáveis de ambiente (`.env`)

| Variável | Descrição | Padrão |
|---|---|---|
| `DB_NAME` | Nome do banco de dados | `sigis` |
| `DB_USER` | Usuário do MySQL usado pela aplicação | `sigis` |
| `DB_PASS` | Senha desse usuário | **obrigatória**, sem padrão |
| `DB_ROOT_PASS` | Senha do usuário `root` do MySQL | **obrigatória**, sem padrão |
| `SEED_TESTE` | `1` para incluir instituições, doações e o usuário de demonstração | `0` |

Sem `DB_PASS` e `DB_ROOT_PASS` preenchidas, o `docker compose up` falha com uma mensagem pedindo para defini-las.

> [!NOTE]
> - O MySQL **não expõe a porta 3306** no host: a aplicação acessa o banco pela rede interna do Docker. Se precisar de um cliente MySQL local, crie um `docker-compose.override.yml` (não versionado) só com essa porta.
> - Os uploads de evidências ficam em `./uploads`, montado como volume, e sobrevivem a rebuilds.
> - `database/mysql-charset.cnf` garante UTF-8 na importação do schema, evitando acentuação corrompida.

## 💻 Rodando sem Docker

**Requisitos:** PHP 8.2+ com a extensão `pdo_mysql`, Apache (ou Nginx) e MySQL 8+.

**1. Crie o banco e importe o schema e as instituições reais:**

```bash
mysql --default-character-set=utf8mb4 -u root -p < database/schema.sql
mysql --default-character-set=utf8mb4 -u root -p sigis < database/import_instituicoes_nn_2026.sql
```

Para incluir dados fictícios de teste, importe também `database/seed_dados_teste.sql`.

**2. Configure as credenciais.** A aplicação procura nesta ordem:

| Prioridade | Onde | Quando usar |
|:---:|---|---|
| 1 | `config/db.local.php` (copie de `config/db.local.php.example`) | Hospedagem compartilhada, onde variáveis de ambiente não chegam ao PHP. Não é versionado. |
| 2 | Variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Servidores em que você controla o ambiente |
| 3 | Padrões de `config/db.php` (`localhost`, `sigis`, `root`, sem senha) | Só para desenvolvimento |

**3. Aponte o document root** do servidor web para a raiz do projeto. O Apache precisa respeitar os `.htaccess` de `config/` e `uploads/` (`AllowOverride All`).

**4. Crie o primeiro administrador**, como em [Primeiro acesso](#-primeiro-acesso), trocando `docker compose exec app php` por `php`.

## 🔑 Primeiro acesso

O banco é criado **sem nenhum usuário**, para que produção nunca tenha uma senha padrão conhecida. Crie o administrador:

```bash
docker compose exec app php scripts/criar_admin.php "Seu Nome" seu-email@exemplo.com
```

A senha temporária aparece na saída do comando e precisa ser trocada no primeiro login.

Se você subiu com `SEED_TESTE=1`, já existe um usuário de demonstração:

| Email | Senha |
|---|---|
| `admin@gersc.org.br` | `gersc123` |

> [!WARNING]
> `SEED_TESTE=1` e o usuário de demonstração são **apenas para uso local**. Nunca use em produção.

## 🐬 Banco de dados

| Arquivo | Uso |
|---|---|
| `database/schema.sql` | Estrutura completa e cadastros base: grupos de impacto, projetos, os 87 itens reais da planilha de controle de doações, estoque inicial e configurações. Não traz instituições nem usuários. |
| `database/import_instituicoes_nn_2026.sql` | As instituições reais da planilha "Controle de doações Norte Nordeste 2026" |
| `database/seed_dados_teste.sql` | Dados de teste opcionais: usuário de demonstração, instituições fictícias, entradas e doações de exemplo |
| `database/migrate_itens_grupos_nn_2026.sql` | Leva um banco criado com o schema antigo ao estado atual. Não é necessária em instalações novas. |
| `database/migrations/` | Alterações incrementais para bancos já existentes. Veja [`database/migrations/README.md`](../database/migrations/README.md). |

O diagrama entidade-relacionamento está em [`docs/erd/erd.png`](erd/erd.png) (também em [PDF](erd/erd.pdf)).

## 🧪 Testes

| Tipo | Como rodar | O que cobre |
|---|---|---|
| Unitários e integração | `php tests/run.php` | Cálculo de vidas, numeração do termo, validação de CNPJ, matriz de permissões e estoque contra um banco descartável |
| E2E (Playwright) | Veja [`tests/e2e/README.md`](../tests/e2e/README.md) | Os 6 cenários principais: entrada, produção, doação, cálculo das vidas, termo e dashboard |
| CI | Automático a cada push e PR ([`ci.yml`](../.github/workflows/ci.yml)) | `php -l` em todos os `.php` mais os testes unitários e de integração |

Resultados e histórico em [`docs/testes.md`](testes.md).

## 🩺 Solução de problemas

| Sintoma | Causa provável | Solução |
|---|---|---|
| `docker compose up` falha pedindo `DB_PASS` ou `DB_ROOT_PASS` | `.env` ausente ou vazio | `cp .env.example .env` e preencha |
| Acentos aparecem corrompidos | Schema importado sem utf8mb4 | Reimporte com `--default-character-set=utf8mb4` |
| Telas abrem sem estilo | Sem acesso à internet (Bootstrap e fontes vêm de CDN) | Verifique a conexão |
| Erro 403 ou 500 em `config/` ou `uploads/` | `.htaccess` ignorado pelo Apache | Ative `AllowOverride All` para a pasta do projeto |
| Não consigo entrar, nenhum usuário existe | O banco nasce sem usuários | Rode `scripts/criar_admin.php` ([Primeiro acesso](#-primeiro-acesso)) |
| Mudei `SEED_TESTE` e nada aconteceu | O seed só roda na criação do volume do banco | `docker compose down -v` e suba de novo (apaga os dados) |
