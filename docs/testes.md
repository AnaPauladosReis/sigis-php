# Testes do SIGIS

Registro dos testes automatizados (tarefa 9.5) e dos testes de aceitação
com a GERSC (tarefa 10.4, ainda pendente). Ver `docs/PLANO-DE-TRABALHO.md`
para o contexto de cada tarefa.

## 1. Testes unitários e de integração (tarefa 9.2)

Executor: `php tests/run.php` (PHP puro, sem Composer). Roda no CI a cada
push/PR (tarefa 9.4), contra um serviço MySQL 8 descartável.

| Cobertura | Resultado | Data |
|---|---|---|
| Cálculo de vidas impactadas (`calcular_vidas`) | Passou | 2026-11-30 |
| Numeração do termo `NNN/AAAA`, incluindo virada de ano (`proximo_numero_termo`) | Passou | 2026-11-30 |
| Validação de CNPJ (`validar_cnpj`) | Passou | 2026-11-30 |
| Extensão do upload de evidência a partir do mime type (`extensao_por_mime`) | Passou | 2026-11-30 |
| Matriz de permissões por perfil (`pode`) | Passou | 2026-11-30 |
| Integração: saldo de estoque nunca fica negativo (`estoque_movimentar` contra o banco `sigis_test`) | Passou | 2026-11-30 |

Resultado agregado da última execução: **28 testes, 0 falhas**.

## 2. Testes E2E com Playwright (tarefa 9.3)

Executor: `npm run test:e2e` (Node, só em desenvolvimento), contra o ambiente
isolado `docker-compose.yml` + `docker-compose.e2e.yml` (porta 8081, banco
descartável com `SEED_TESTE=1`). Cobre os 6 cenários do documento da GERSC.

| # | Cenário | Arquivo | Resultado | Data |
|---|---|---|---|---|
| 1 | Registro de entrada de materiais | `01-entrada.spec.js` | Passou | 2026-11-30 |
| 2 | Produção social (consumo, geração e resíduo) | `02-producao.spec.js` | Passou | 2026-11-30 |
| 3 | Realização da doação | `03-doacao.spec.js` | Passou | 2026-11-30 |
| 4 | Cálculo das vidas impactadas | `04-calculo-vidas.spec.js` | Passou | 2026-11-30 |
| 5 | Geração do termo de doação | `05-termo.spec.js` | Passou | 2026-11-30 |
| 6 | Dashboard e indicadores | `06-dashboard.spec.js` | Passou | 2026-11-30 |

## 3. Integração contínua (tarefa 9.4)

`.github/workflows/ci.yml` roda `php -l` em todos os `.php` do repositório e
`tests/run.php` a cada push/PR. Os testes E2E (seção 2) ainda não estão no
CI — exigiriam Node, Playwright e Docker dentro do runner — e continuam
sendo rodados manualmente antes de cada entrega relevante.

## 4. Testes de aceitação com a GERSC (tarefa 10.4)

**Pendente.** Esta seção será preenchida após a sessão de validação com a
GERSC, cobrindo os critérios do documento de requisitos:

| Critério | Resultado | Data | Observações |
|---|---|---|---|
| Controle dos projetos sociais | Pendente | — | — |
| Registro de entradas e saídas de materiais | Pendente | — | — |
| Produção social | Pendente | — | — |
| Cálculo automático das vidas impactadas | Pendente | — | — |
| Geração automática do termo de doação | Pendente | — | — |
| Evidências | Pendente | — | — |
| Indicadores atualizados | Pendente | — | — |
| Relatórios | Pendente | — | — |
| Rastreabilidade | Pendente | — | — |
