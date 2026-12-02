# 🌐 Implantação

[← Voltar ao README](../README.md)

Como a instância de produção do SIGIS é publicada, atualizada e protegida com backups.

**Neste guia:** [Produção](#-produção) · [Atualizações de banco](#-atualizações-de-banco-migrations) · [Backup](#-backup) · [Restauração](#-restauração) · [Pendências](#-pendências)

## 🏠 Produção

A instância de referência roda em **hospedagem compartilhada**, sem Docker e sem VPS. A justificativa dessa escolha está no [plano de trabalho](PLANO-DE-TRABALHO.md).

| Item | Como funciona |
|---|---|
| Deploy | Automático a cada `git push` em `main` (painel da hospedagem → Git, publicando em `public_html`) |
| Banco de dados | MySQL do próprio plano de hospedagem |
| Credenciais | `config/db.local.php`, não versionado |
| HTTPS | Certificado emitido e renovado automaticamente pela hospedagem |
| Build | Nenhum: sem Composer e sem dependências externas, basta copiar os arquivos |

Como não há etapa de build, também é possível publicar manualmente: copie os arquivos por FTP, importe o schema pelo phpMyAdmin e crie o primeiro administrador por SSH (se disponível) ou localmente, apontando para o banco remoto.

Detalhes completos em [Documentação técnica → Produção](documentacao-tecnica.md#produção-tarefa-101).

> [!CAUTION]
> Nunca use `SEED_TESTE=1` nem o usuário de demonstração em produção. Crie o primeiro administrador com `scripts/criar_admin.php`, como no [guia de instalação](instalacao.md#-primeiro-acesso).

> [!IMPORTANT]
> Todo push em `main` vai direto para produção. Para mudanças maiores, trabalhe em outra branch e faça o merge só depois de conferir.

## 🔄 Atualizações de banco (migrations)

O deploy **só copia os arquivos**, nunca altera o banco. Ao publicar código que muda o schema (qualquer arquivo novo em `database/migrations/`):

1. Identifique as migrations novas em `database/migrations/`.
2. Aplique-as no banco de produção, em ordem numérica, **antes ou logo depois** do deploy.
3. Confira se as telas afetadas abrem sem erro.

Instruções detalhadas em [`database/migrations/README.md`](../database/migrations/README.md).

## 💾 Backup

```bash
scripts/backup.sh [diretório_destino]
```

| O que é salvo | Formato |
|---|---|
| Banco de dados | Dump do `mysqldump`, comprimido (`sigis_AAAA-MM-DD_HHMMSS.sql.gz`) |
| Evidências (`uploads/`) | `uploads_AAAA-MM-DD_HHMMSS.tar.gz` |

- **Retenção:** backups com mais de 7 dias no mesmo diretório são apagados automaticamente.
- **Credenciais:** lidas de `config/db.local.php` se existir, senão das variáveis `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS`.
- **Agendamento em produção:** já ativo pelo painel da hospedagem, em **Avançado → Cron Jobs** (não há `crontab` de sistema), rodando diariamente às 3h.

> [!NOTE]
> Nessa hospedagem, a raiz real da aplicação é `/home/<usuário>/domains/<domínio>/public_html/`, não `/home/<usuário>/public_html/` — o caminho que o painel sugere por padrão. Um comando de cron com o caminho errado falha **em silêncio** (sem log, sem erro visível), então confira o caminho completo ao configurar ou editar o job.

## 🔁 Restauração

```bash
# banco de dados
gunzip < backups/sigis_AAAA-MM-DD_HHMMSS.sql.gz | mysql -u root -p sigis

# uploads (evidências)
tar -xzf backups/uploads_AAAA-MM-DD_HHMMSS.tar.gz -C .
```

## 📌 Pendências

- [ ] Validação final com a GERSC. O roteiro está pronto em [`docs/testes.md`](testes.md) e em PDF para impressão em [`docs/roteiro-aceitacao-gersc.pdf`](roteiro-aceitacao-gersc.pdf).
