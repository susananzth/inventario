import { expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

export async function login(page: Page) {
    await page.goto('/login');
    await page.getByLabel('Correo Electrónico').fill('admin@invexpyme.com');
    await page.getByPlaceholder('••••••••').fill('password');
    await page.getByRole('button', { name: 'Acceder' }).click();
    await expect(page).not.toHaveURL(/\/login/);
}

/** Abre la caja desde el propio POS si el turno no está abierto. */
export async function openPos(page: Page) {
    await page.goto('/sales/pos');
    const open = page.getByRole('button', { name: 'Abrir caja y vender' });

    if (await open.isVisible()) {
        await page.getByLabel('Caja', { exact: true }).selectOption({ index: 1 });
        await open.click();
    }

    await expect(page.getByPlaceholder('Buscar o escanear código…')).toBeVisible();
}

/** Falla ante problemas graves o críticos de accesibilidad (los menores se revisan aparte). */
export async function expectAccessible(page: Page) {
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
    const serious = violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    expect(serious.map((v) => `${v.id}: ${v.nodes.length}`)).toEqual([]);
}
