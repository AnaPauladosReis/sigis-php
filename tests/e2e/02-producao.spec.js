// Cenario 2 (documento GERSC): producao social (consumo de material e geracao de produto).
const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

async function lerSaldo(page, nomeItem) {
  await page.goto('/estoque.php');
  const texto = await page.locator('tr', { hasText: nomeItem }).locator('td').nth(2).innerText();
  return parseFloat(texto.replace(/\./g, '').replace(',', '.'));
}

test('registra uma producao social e atualiza consumo, geracao e residuo', async ({ page }) => {
  await login(page);

  const saldoConsumidoAntes = await lerSaldo(page, 'Travesseiro Viscose Lez a Lez');
  const saldoGeradoAntes = await lerSaldo(page, 'Naninhas');

  await page.goto('/producao.php');
  await page.getByRole('button', { name: '+ Registrar Produção' }).click();
  const modal = page.locator('#modalProducao');
  await modal.locator('input[name="data_producao"]').fill(new Date().toISOString().slice(0, 10));
  await modal.locator('select[name="projeto_id"]').selectOption({ label: 'Retalhos do Bem' });
  const itemConsumidoOption = modal.locator('select[name="item_consumido_id"] option', { hasText: 'Travesseiro Viscose Lez a Lez' });
  const itemConsumidoValor = await itemConsumidoOption.getAttribute('value');
  await modal.locator('select[name="item_consumido_id"]').selectOption(itemConsumidoValor);
  await modal.locator('input[name="qtd_consumida"]').fill('5');
  await modal.locator('select[name="item_gerado_id"]').selectOption({ label: 'Naninhas (un)' });
  await modal.locator('input[name="quantidade_gerada"]').fill('3');
  await modal.locator('input[name="residuo_kg"]').fill('1.5');
  await modal.locator('button[type="submit"]').click();

  await expect(page.getByText('Produção registrada e estoque atualizado.')).toBeVisible();
  const primeiraLinha = page.locator('table tbody tr').first();
  await expect(primeiraLinha).toContainText('Naninhas');
  await expect(primeiraLinha).toContainText('1,5 kg');

  const saldoConsumidoDepois = await lerSaldo(page, 'Travesseiro Viscose Lez a Lez');
  const saldoGeradoDepois = await lerSaldo(page, 'Naninhas');
  expect(saldoConsumidoDepois).toBeCloseTo(saldoConsumidoAntes - 5, 3);
  expect(saldoGeradoDepois).toBeCloseTo(saldoGeradoAntes + 3, 3);
});
