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

**Pendente.** Roteiro para seguir durante a sessão com a GERSC — fazer os
lançamentos de teste no ambiente de produção (ou um ambiente com
`SEED_TESTE=1`, se preferir não misturar com dados reais) e marcar cada
item. Ao final, preencher a tabela-resumo da seção 4.2 e registrar os
ajustes pedidos na seção 4.3.

### 4.1 Roteiro, critério por critério

**Controle dos projetos sociais**
- [ ] Criar um projeto social novo (nome, descrição, grupo de impacto) e confirmar que aparece na listagem.
- [ ] Editar esse projeto e mudar o status para "Encerrado"; confirmar que reflete na listagem.
- [ ] Tentar excluir um projeto que já tem itens/entradas vinculados e confirmar que o sistema bloqueia a exclusão (RN037 — nunca excluir cadastro em uso).

**Entradas e saídas de materiais**
- [ ] Registrar uma entrada de material vinculada a um projeto e a uma origem; conferir que o saldo do item sobe em Estoque.
- [ ] Conferir no Histórico de Movimentações que essa entrada aparece com o saldo resultante correto.
- [ ] Ajustar manualmente o saldo de um item (Estoque → Ajustar) com um motivo; conferir que aparece como `ajuste` no histórico.

**Produção social**
- [ ] Registrar uma produção que consome um item do estoque e gera outro; conferir que o saldo do item consumido desce e do item gerado sobe, na hora.
- [ ] Conferir que o resíduo reaproveitado (kg) informado aparece corretamente na listagem de produções.

**Cálculo automático das vidas impactadas**
- [ ] Direcionar uma doação com pelo menos 2 itens de multiplicadores diferentes; conferir que o total de vidas impactadas mostrado na revisão bate com "quantidade × multiplicador" somado entre os itens.
- [ ] Conferir que esse mesmo valor aparece no Termo de Doação gerado e soma corretamente no KPI "Vidas impactadas" do Dashboard.

**Geração automática do termo de doação**
- [ ] Confirmar uma doação e verificar que o termo é gerado automaticamente (sem nenhum passo manual), numerado `NNN/AAAA`.
- [ ] Confirmar uma segunda doação no mesmo ano e checar que o número é o próximo da sequência.
- [ ] Confirmar com a GERSC se a numeração reiniciar a cada ano novo (já implementado) está de acordo com o esperado — decisão #5 do plano de trabalho.

**Evidências**
- [ ] Enviar uma evidência (foto) vinculada a uma instituição, uma vez sem vínculo a doação e outra vez vinculada a uma doação específica.
- [ ] Conferir que as duas aparecem na listagem de Evidências, filtráveis por instituição e período.

**Indicadores atualizados**
- [ ] No Dashboard, conferir que os KPIs refletem os lançamentos feitos nesta sessão (instituições atendidas, projetos ativos, doações, itens produzidos/doados, resíduos, vidas impactadas, toneladas reutilizadas).
- [ ] Trocar o filtro de período (Mês atual / Ano atual / Personalizado) e conferir que os números mudam de acordo.

**Relatórios**
- [ ] Visualizar cada um dos 6 relatórios gerenciais (projetos, instituições, entradas, produção, doações, vidas impactadas).
- [ ] Exportar pelo menos um relatório em CSV e abrir numa planilha pra conferir que os dados batem com o visualizado no sistema.

**Rastreabilidade**
- [ ] Na tela de Auditoria, conferir que as ações feitas durante a sessão aparecem com usuário, data e o que mudou.
- [ ] Conferir que cada lançamento (entrada, produção, doação) mostra quem o criou, no Histórico de Movimentações e nas listagens.

### 4.2 Resumo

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

### 4.3 Ajustes solicitados pela GERSC

_A preencher após a sessão: o que foi pedido, e em qual tarefa/commit foi resolvido._
