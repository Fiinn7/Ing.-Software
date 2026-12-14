export function ProductCardSkeleton() {
  return (
    <div className="product-card">
      <div className="product-card-img skeleton" />
      <div className="product-card-body">
        <div className="skeleton skeleton-line" style={{ width: '40%', height: '11px' }} />
        <div className="skeleton skeleton-line" style={{ width: '70%', height: '17px', marginTop: 8 }} />
        <div className="skeleton skeleton-line" style={{ width: '90%', height: '13px', marginTop: 10 }} />
        <div className="skeleton skeleton-line" style={{ width: '50%', height: '18px', marginTop: 14 }} />
      </div>
    </div>
  );
}

export function ProductGridSkeleton({ count = 6 }) {
  return (
    <div className="product-grid">
      {Array.from({ length: count }).map((_, i) => (
        <ProductCardSkeleton key={i} />
      ))}
    </div>
  );
}

export function PdpSkeleton() {
  return (
    <div className="pdp-grid">
      <div className="skeleton" style={{ borderRadius: 16, aspectRatio: '4 / 3', width: '100%' }} />
      <div className="pdp-details">
        <div className="skeleton skeleton-line" style={{ width: '30%', height: '12px' }} />
        <div className="skeleton skeleton-line" style={{ width: '65%', height: '28px', marginTop: 10 }} />
        <div className="skeleton skeleton-line" style={{ width: '25%', height: '22px', marginTop: 10 }} />
        <div className="skeleton skeleton-line" style={{ width: '100%', height: '14px', marginTop: 14 }} />
        <div className="skeleton skeleton-line" style={{ width: '80%', height: '14px', marginTop: 6 }} />
        <div className="skeleton skeleton-line" style={{ width: '100%', height: '48px', marginTop: 24 }} />
      </div>
    </div>
  );
}

export function FacturaSkeleton() {
  return (
    <div className="factura-card">
      <div className="skeleton skeleton-line" style={{ width: '40%', height: '16px' }} />
      <div className="skeleton skeleton-line" style={{ width: '70%', height: '13px', marginTop: 12 }} />
      <div className="skeleton skeleton-line" style={{ width: '55%', height: '13px', marginTop: 8 }} />
    </div>
  );
}
