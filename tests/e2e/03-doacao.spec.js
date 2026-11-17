// Cenario 3 (documento GERSC): realizacao da doacao.
const { test, expect } = require('@playwright/test');
const { login, realizarDoacao } = require('./helpers');

test('direciona uma doacao e ela aparece no historico com a instituicao correta', async ({ page }) => {
  await login(page);

  await realizarDoacao(page, { instituicao: 'Abrigo Casa Feliz', item: 'Mantas de Malha', quantidade: 2 });
  await expect(page.getByText('Doação confirmada. Termo')).toBeVisible();

  await page.goto('/doacoes_historico.php');
  const primeiraLinha = page.locator('table tbody tr').first();
  await expect(primeiraLinha).toContainText('Abrigo Casa Feliz');
});
