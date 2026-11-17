# Testes E2E (tarefa 9.3)

Playwright, em Node — só em ambiente de desenvolvimento, não faz parte do
runtime da aplicação (PHP puro, sem Composer, continua sem dependências em
produção). Cobre os 6 cenários do documento da GERSC:

1. Registro de entrada (`01-entrada.spec.js`)
2. Produção social (`02-producao.spec.js`)
3. Realização da doação (`03-doacao.spec.js`)
4. Cálculo das vidas impactadas (`04-calculo-vidas.spec.js`)
5. Geração do termo (`05-termo.spec.js`)
6. Dashboard e indicadores (`06-dashboard.spec.js`)

## Como rodar

Os testes precisam de uma instância própria da aplicação, com um banco de
dados descartável e os dados de teste (`SEED_TESTE=1`), separada do ambiente
de desenvolvimento normal (porta 8081, não 8080, e um volume de banco só
dela).

```bash
# 1. Instalar as dependências (uma vez) e os navegadores do Playwright
npm install
npx playwright install chromium

# 2. Subir o ambiente de teste isolado (porta 8081, banco "sigis_test_e2e" descartável)
docker compose -f docker-compose.yml -f docker-compose.e2e.yml -p sigis_e2e up -d --build

# 3. Rodar os testes
npm run test:e2e

# 4. Derrubar o ambiente de teste (apaga o volume do banco de teste)
docker compose -f docker-compose.yml -f docker-compose.e2e.yml -p sigis_e2e down -v
```

Os testes rodam em sequência (`workers: 1`, `fullyParallel: false`), pois
compartilham o mesmo banco: cada cenário parte do estado deixado pelos
anteriores (estoque, termos emitidos) em vez de assumir valores absolutos.
