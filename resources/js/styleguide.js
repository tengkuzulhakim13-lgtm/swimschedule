// Style guide only: show the real rendered value of each colour swatch
// and whether the Inter font has loaded.

const canvas = document.createElement('canvas');
canvas.width = 1;
canvas.height = 1;
const context = canvas.getContext('2d', { willReadFrequently: true });

function toHex(cssColour) {
    context.clearRect(0, 0, 1, 1);
    context.fillStyle = cssColour;
    context.fillRect(0, 0, 1, 1);
    const [r, g, b] = context.getImageData(0, 0, 1, 1).data;

    return '#' + [r, g, b].map((part) => part.toString(16).padStart(2, '0')).join('').toUpperCase();
}

function showSwatchValues() {
    document.querySelectorAll('[data-swatch]').forEach((swatch) => {
        const label = swatch.parentElement.querySelector('[data-swatch-value]');
        label.textContent = toHex(getComputedStyle(swatch).backgroundColor);
    });
}

async function showFontChecks() {
    await document.fonts.ready;
    document.querySelectorAll('[data-font-check]').forEach((element) => {
        const loaded = document.fonts.check(`16px "${element.dataset.fontCheck}"`);
        element.textContent = loaded ? 'yes' : 'no (using fallback)';
    });
}

showSwatchValues();
showFontChecks();
