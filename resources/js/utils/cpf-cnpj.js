// Gerador/validador de CPF e CNPJ numéricos (substitui o pacote
// cpf-cnpj-validator, cuja v1 arrastava @hapi/joi vulnerável e cuja v2 só
// gera CNPJ alfanumérico). Mesmo contrato da v1: generate(), format(), isValid().

const onlyDigits = (value) => String(value ?? "").replace(/\D/g, "");

const randomDigits = (length) =>
    Array.from({ length }, () => Math.floor(Math.random() * 10)).join("");

const allSameDigit = (digits) => /^(\d)\1*$/.test(digits);

function checkDigit(base, weights) {
    const sum = [...base].reduce((acc, d, i) => acc + Number(d) * weights[i], 0);
    const rest = sum % 11;
    return rest < 2 ? 0 : 11 - rest;
}

const CPF_W1 = [10, 9, 8, 7, 6, 5, 4, 3, 2];
const CPF_W2 = [11, 10, 9, 8, 7, 6, 5, 4, 3, 2];
const CNPJ_W1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
const CNPJ_W2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

function withDigits(base, w1, w2) {
    const d1 = checkDigit(base, w1);
    return base + d1 + checkDigit(base + d1, w2);
}

export const cpf = {
    generate(formatted = false) {
        let base;
        do {
            base = randomDigits(9);
        } while (allSameDigit(base));
        const value = withDigits(base, CPF_W1, CPF_W2);
        return formatted ? cpf.format(value) : value;
    },
    format(value) {
        return onlyDigits(value).replace(/^(\d{3})(\d{3})(\d{3})(\d{2})$/, "$1.$2.$3-$4");
    },
    isValid(value) {
        const digits = onlyDigits(value);
        // 123.456.789-09 tem DV correto, mas é um CPF de exemplo conhecido.
        if (digits.length !== 11 || allSameDigit(digits) || digits === "12345678909") return false;
        return withDigits(digits.slice(0, 9), CPF_W1, CPF_W2) === digits;
    },
};

export const cnpj = {
    generate(formatted = false) {
        let base;
        do {
            base = randomDigits(8) + "0001";
        } while (allSameDigit(base.slice(0, 8)));
        const value = withDigits(base, CNPJ_W1, CNPJ_W2);
        return formatted ? cnpj.format(value) : value;
    },
    format(value) {
        return onlyDigits(value).replace(
            /^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/,
            "$1.$2.$3/$4-$5",
        );
    },
    isValid(value) {
        const digits = onlyDigits(value);
        if (digits.length !== 14 || allSameDigit(digits)) return false;
        return withDigits(digits.slice(0, 12), CNPJ_W1, CNPJ_W2) === digits;
    },
};
