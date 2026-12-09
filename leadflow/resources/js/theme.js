/**
 * Chart colours, defined once. The values come from the CSS variables in
 * resources/css/app.css, so there is no second copy of the hex codes.
 */
const css = getComputedStyle(document.documentElement);
const color = (name) => css.getPropertyValue(`--color-${name}`).trim();

/** Fixed order for categorical series: a source keeps its colour. */
export const chartPalette = ['primary', 'secondary', 'success', 'danger', 'chart-neutral'].map(color);

/** Same colours as the pipeline status badges, keyed by status label. */
export const statusColors = {
    New: color('secondary'),
    Contacted: color('primary-light'),
    Qualified: color('primary'),
    Won: color('success'),
    Lost: color('danger'),
    Converted: color('primary-hover'),
};

export const chartColors = {
    primary: color('primary'),
    neutral: color('chart-neutral'),
    text: color('muted'),
    grid: color('border'),
    card: color('card'),
};
