// Cenario 6 (documento GERSC): dashboard e indicadores.
const { test, expect } = require('@playwright/test');
const { login } = require('./helpers');

test('dashboard mostra os indicadores e o filtro de periodo funciona', async ({ page }) => {
  await login(page);
  await page.goto('/dashboard.php');

  await expect(page.getByText('Instituições atendidas')).toBeVisible();
  await expect(page.getByText('Projetos ativos')).toBeVisible();
  await expect(page.getByText('Doações realizadas')).toBeVisible();
  await expect(page.getByText('Vidas impactadas')).toBeVisible();
  await expect(page.getByText('Toneladas reutilizadas')).toBeVisible();

  const doacoesMes = await page.locator('.kpi-label', { hasText: 'Doações realizadas' }).locator('xpath=../div[@class="kpi-value"]').innerText();

  await page.locator('#periodoSelect').selectOption('ano');
  await page.getByRole('button', { name: 'Filtrar' }).click();
  await expect(page).toHaveURL(/periodo=ano/);

  const doacoesAno = await page.locator('.kpi-label', { hasText: 'Doações realizadas' }).locator('xpath=../div[@class="kpi-value"]').innerText();
  // o ano inteiro inclui o mes atual, entao nunca tem menos doacoes que o mes sozinho.
  expect(parseInt(doacoesAno.replace(/\./g, ''), 10)).toBeGreaterThanOrEqual(parseInt(doacoesMes.replace(/\./g, ''), 10));
});
