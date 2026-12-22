/** User supplied units only; no demo rates or engineering coefficients. */
export function number(value, min = 0, max = 1e12, integer = false) {
    const text = String(value ?? '').trim().replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 1776))
        .replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 1632)).replace(/٬/g, '').replace(/[٫,]/g, '.');
    if (!/^(?:\d+(?:\.\d+)?|\.\d+)$/.test(text)) return null;
    const n = Number(text);
    return Number.isFinite(n) && n >= min && n <= max && (!integer || Number.isInteger(n)) ? n : null;
}
export function calculate(tool, values) {
    const rules = {
        shed: [[1,1e7], [0.1,1000], [1,1e12], [0,1e12]],
        heating: [[0.1,10000],[0.1,10000],[0.1,100],[0.1,100],[0.01,20]],
        steel: [[0.1,100000],[0.1,100000],[0.01,1000],[1,100000,true],[1000,30000]],
    };
    if (!rules[tool] || values.length !== rules[tool].length) return null;
    const parsed = values.map((value, i) => number(value, ...rules[tool][i]));
    if (parsed.includes(null)) return null;
    const [a,b,c,d,e] = parsed;
    const result = tool === 'shed' ? a*(b*c+d) : tool === 'heating' ? a*b*c*d*e/1000 : a*b*c*d*e/1e9;
    return Number.isFinite(result) ? result : null;
}
