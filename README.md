<div align="center">

<img src="assets/img/logo-hands.png" alt="Logo do SIGIS" width="140">

# SIGIS

**Sistema Integrado de Gestão de Impacto Social, Produção Social e Doações**

[![CI](https://github.com/AnaPauladosReis/sigis-php/actions/workflows/ci.yml/badge.svg)](https://github.com/AnaPauladosReis/sigis-php/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Bootstrap 5](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

[Funcionalidades](#-funcionalidades) ·
[Arquitetura](#-arquitetura) ·
[Segurança](#-segurança) ·
[Estrutura](#-estrutura-do-projeto) ·
[Documentação](#-documentação)

</div>

---

O **SIGIS** é uma aplicação web para organizações sociais gerenciarem todo o ciclo de reaproveitamento de materiais: da entrada de doações até a produção e o direcionamento final para instituições beneficiadas, com emissão de termo de doação e registro de evidências.

```mermaid
flowchart LR
    A[📦 Entrada de material] --> B[🗄️ Estoque]
    B --> C[🧵 Produção Social]
    C --> D[🤝 Doação]
    B --> D
    D --> E[📄 Termo + 📸 Evidências]
```

Projeto desenvolvido como Trabalho de Conclusão de Curso de Análise e Desenvolvimento de Sistemas do **UniSENAI**, para a **GERSC**.

> [!TIP]
> Para rodar localmente, veja o **[guia de instalação](docs/instalacao.md)**. Para publicar e manter em produção, veja o **[guia de implantação](docs/implantacao.md)**.

![Dashboard do SIGIS](docs/screenshots/dashboard.jpg)

## ✨ Funcionalidades

#### 📋 Cadastros

| Módulo | O que faz |
|---|---|
| **Projetos Sociais** | Cadastro, edição e exclusão dos projetos mantidos pela organização, vinculados a um grupo de impacto. |
| **Grupos de Impacto & Itens** | Categorias de materiais (têxteis, plásticos, móveis, eletrônicos, alimentos, higiene etc.) e seus itens, com unidade, peso unitário, multiplicador de impacto e projeto associado. |
| **Instituições Beneficiadas** | CNPJ, razão social, responsável e indicação de acolhimento. A exclusão é bloqueada quando há doações ou evidências vinculadas. |
| **Origens das Entradas** | De onde vêm os materiais recebidos (indústria, campanha, doação espontânea etc.). |

#### ⚙️ Operações

| Módulo | O que faz |
|---|---|
| **Entradas de Materiais** | Registro dos materiais recebidos, sempre vinculado a um projeto, alimentando o estoque. |
| **Estoque** | Saldo atual por item, com estoque mínimo e histórico de movimentações e ajustes. |
| **Produção Social** | Material consumido, produto gerado e resíduo reaproveitado. |
| **Direcionamento de Doações** | Fluxo em etapas (instituição → itens → confirmação) que baixa o estoque, calcula as vidas impactadas e gera o termo. |
| **Histórico de Doações** | Doações realizadas, com cancelamento das lançadas por engano: os itens voltam ao estoque e o termo é removido. |
| **Trocas Solidárias** | Um item sai do estoque e outro entra, na mesma operação, em trocas com parceiros externos. |

#### 📄 Documentos e painel

| Módulo | O que faz |
|---|---|
| **Termo de Doação** | Documento pronto para impressão, numerado no padrão `NNN/AAAA` (a sequência reinicia a cada ano). |
| **Evidências & Relatórios** | Fotos vinculadas às instituições e relatórios de projetos, instituições, entradas, produção, doações e vidas impactadas, com filtro por período. |
| **Dashboard** | Indicadores de impacto (peso reaproveitado, vidas impactadas, produção por projeto) com filtro por período, mais busca global na barra superior. |

#### 🔐 Administração

| Módulo | O que faz |
|---|---|
| **Usuários** | Criados por um Administrador, com senha temporária e troca obrigatória no primeiro acesso. Perfis **Administrador**, **Gestor** e **Colaborador**, cada um com suas telas liberadas. |
| **Auditoria** | Quem criou, editou ou excluiu o quê, com data e valores antes e depois. |
| **Configurações** | Dados do termo de doação (regional, cidade, signatário) e número inicial do termo, editáveis sem mexer em código. |

<table>
  <tr>
    <td align="center"><img src="docs/screenshots/doacoes_passo2.jpg" alt="Direcionamento de doações" width="100%"><br><sub><b>Direcionamento de doações</b></sub></td>
    <td align="center"><img src="docs/screenshots/termo.jpg" alt="Termo de doação" width="100%"><br><sub><b>Termo de doação</b></sub></td>
    <td align="center"><img src="docs/screenshots/estoque.jpg" alt="Estoque" width="100%"><br><sub><b>Estoque</b></sub></td>
  </tr>
</table>

## 🧱 Arquitetura

O código é **PHP procedural, de propósito**: a lógica de cada tela fica visível no próprio arquivo, a publicação dispensa Composer e ferramentas de build, e não há dependências de terceiros no servidor. É uma escolha proporcional ao porte do projeto (uma desenvolvedora).

Cada módulo segue o padrão de dois arquivos:

```mermaid
flowchart LR
    U((Usuário)) -- GET --> T["X.php<br/>listagem e formulário"]
    T -- POST + token CSRF --> S["X_salvar.php<br/>valida e grava"]
    S -- transação PDO --> DB[(MySQL)]
    S -- redirect + mensagem flash --> T
```

Operações que mexem no estoque (entrada, produção, doação e cancelamento de doação) rodam dentro de transação.

| Camada | Tecnologia |
|---|---|
| Back-end | PHP 8.2+ procedural, sem framework e sem Composer |
| Banco de dados | MySQL 8, via PDO com *prepared statements* |
| Interface | Bootstrap 5, Bootstrap Icons e Google Fonts |
| Ambiente local | Docker e Docker Compose |
| Testes | Testes em PHP puro, Playwright para E2E e GitHub Actions para CI |

> [!NOTE]
> Bootstrap, ícones e fontes vêm de CDN. Sem acesso à internet, o sistema abre sem estilo.

O modelo de dados está no [diagrama entidade-relacionamento](docs/erd/erd.png) ([PDF](docs/erd/erd.pdf)).

## 🔒 Segurança

| Risco | Proteção |
|---|---|
| Vazamento de senhas | Hash bcrypt (`password_hash` / `password_verify`) |
| Acesso sem login | Sessão verificada por `require_login()` no topo de cada página |
| Acesso indevido entre perfis | `require_perfil()` / `pode()`, com a matriz de permissões testada em `tests/run.php` |
| CSRF | `csrf_field()` / `csrf_check()` em todos os formulários |
| SQL injection | PDO com `ATTR_EMULATE_PREPARES => false` e consultas parametrizadas |
| XSS | Toda saída HTML escapada pelo helper `e()` |
| Upload malicioso | Apenas imagens (JPEG, PNG, WebP, GIF), verificadas por `mime_content_type` |
| Acesso direto a arquivos sensíveis | `.htaccess` bloqueia PHP em `uploads/` e o acesso a `config/` |
| Senha padrão conhecida | O banco nasce sem usuários. O primeiro administrador é criado por `scripts/criar_admin.php` |

## 📁 Estrutura do projeto

```text
sigis-php/
├── assets/        CSS e imagens (logo, favicon)
├── config/        Conexão com o banco (db.php) e exemplo de override local
├── database/      Schema, migrations, seed de testes e importação de instituições
├── docs/          Guias, documentação técnica, diagrama ER e capturas de tela
├── includes/      bootstrap.php (sessão + conexão), functions.php (helpers) e layout
├── scripts/       criar_admin.php e backup.sh
├── tests/         Testes unitários e de integração (PHP) e E2E (Playwright)
├── uploads/       Evidências enviadas pelos usuários
└── *.php          Uma página por funcionalidade (dashboard, projetos, estoque, doacoes...)
```

## 📚 Documentação

| Documento | Conteúdo |
|---|---|
| 🚀 [Guia de instalação](docs/instalacao.md) | Rodar com e sem Docker, `.env`, primeiro acesso, banco de dados, testes e solução de problemas |
| 🌐 [Guia de implantação](docs/implantacao.md) | Produção, migrations, backup, restauração e pendências |
| 🧭 [Manual do usuário](docs/manual-usuario.md) | Passo a passo de cada tela, por perfil |
| 🔧 [Documentação técnica](docs/documentacao-tecnica.md) | Contexto, arquitetura, modelo de dados, infraestrutura e telas |
| ✅ [Registro dos testes](docs/testes.md) | Resultados dos testes automatizados e roteiro de aceitação |
| 🗺️ [Plano de trabalho](docs/PLANO-DE-TRABALHO.md) | Fases e tarefas até a banca final |
| 🖼️ [Capturas de tela](docs/screenshots/) · [Diagrama ER](docs/erd/erd.pdf) | Todas as telas e o modelo de dados |
