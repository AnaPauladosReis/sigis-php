// Cenario 1 (documento GERSC): registro de entrada de materiais.
const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

test('registra uma entrada de material e atualiza o estoque', async ({ page }) => {
  await login(page);

  // Cadastra uma origem de teste, usada logo em seguida.
  await page.goto('/origens.php');
  await page.getByRole('button', { name: '+ Nova Origem' }).click();
  await page.locator('#modalOrigem input[name="nome"]').fill('Origem Teste E2E');
  await page.locator('#modalOrigem select[name="categoria"]').selectOption('Outra');
  await page.locator('#modalOrigem button[type="submit"]').click();
  await expect(page.getByText('cadastrada com sucesso')).toBeVisible();
  await expect(page.getByRole('cell', { name: 'Origem Teste E2E', exact: true })).toBeVisible();

  const origemOption = page.locator('select[name="origem_id"] option', { hasText: 'Origem Teste E2E' });

  // Saldo atual do item antes da entrada, para comparar depois.
  await page.goto('/estoque.php');
  const saldoAntesTexto = await page.locator('tr', { hasText: 'Travesseiro Grande' }).locator('td').nth(2).innerText();
  const saldoAntes = parseFloat(saldoAntesTexto.replace(/\./g, '').replace(',', '.'));

  await page.goto('/entradas.php');
  await page.getByRole('button', { name: '+ Registrar Entrada' }).click();
  const modal = page.locator('#modalEntrada');
  await modal.locator('input[name="data_entrada"]').fill(new Date().toISOString().slice(0, 10));
  const origemId = await origemOption.getAttribute('value');
  await modal.locator('select[name="origem_id"]').selectOption(origemId);
  await modal.locator('select[name="projeto_id"]').selectOption({ label: 'Retalhos do Bem' });
  await modal.locator('select[name="item_id"]').selectOption({ label: 'Travesseiro Grande (un)' });
  await modal.locator('input[name="quantidade"]').fill('5');
  await modal.locator('button[type="submit"]').click();

  await expect(page.getByText('Entrada registrada e estoque atualizado.')).toBeVisible();
  const primeiraLinha = page.locator('table tbody tr').first();
  await expect(primeiraLinha).toContainText('Travesseiro Grande');
  await expect(primeiraLinha).toContainText('5');

  await page.goto('/estoque.php');
  const saldoDepoisTexto = await page.locator('tr', { hasText: 'Travesseiro Grande' }).locator('td').nth(2).innerText();
  const saldoDepois = parseFloat(saldoDepoisTexto.replace(/\./g, '').replace(',', '.'));
  expect(saldoDepois).toBeCloseTo(saldoAntes + 5, 3);
});
