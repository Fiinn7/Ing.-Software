export const UMBRAL_POCAS_UNIDADES = 50;

export function esPocasUnidades(stockTotal) {
  return stockTotal != null && stockTotal > 0 && stockTotal <= UMBRAL_POCAS_UNIDADES;
}
