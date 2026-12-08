import { STORE_LIST } from '../data/stores';
import { StoreId, StoreModel } from '../types/store';

interface ProofBandProps {
  store: StoreModel;
  onSelectStore: (id: StoreId) => void;
  onOpenPalette: () => void;
}

export function ProofBand({ store, onSelectStore, onOpenPalette }: ProofBandProps) {
  const { theme } = store;

  return (
    <>
      <section
        id="respaldo"
        className={`border-t ${theme.borderHairline} ${theme.surfaceMuted} py-16 lg:py-24 transition-colors duration-200`}
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            <div className="lg:col-span-5 space-y-4">
              <p className={`text-xs sm:text-sm font-medium ${theme.accentTextOnSurface}`}>
                {store.proofKicker}
              </p>
              <h2
                className={`${theme.displayFont} text-2xl sm:text-3xl lg:text-4xl font-semibold leading-tight tracking-tight text-balance ${theme.textPrimary}`}
              >
                {store.proofHeadline}
              </h2>
              <p className={`text-sm sm:text-base leading-relaxed ${theme.textSecondary}`}>
                {store.proofBody}
              </p>
            </div>

            <div className="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-6">
              {store.proofMetrics.map((metric) => (
                <div
                  key={metric.label}
                  className={`p-6 border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} space-y-2`}
                >
                  <p
                    className={`${theme.displayFont} text-3xl font-semibold font-mono-tabular ${theme.textPrimary}`}
                  >
                    {metric.value}
                  </p>
                  <p className={`text-sm font-semibold ${theme.textPrimary}`}>{metric.label}</p>
                  <p className={`text-xs sm:text-sm leading-relaxed ${theme.textMuted}`}>
                    {metric.detail}
                  </p>
                </div>
              ))}
            </div>
          </div>

          <figure
            className={`p-6 sm:p-8 border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} flex flex-col lg:flex-row lg:items-center justify-between gap-6`}
          >
            <blockquote
              className={`text-base sm:text-lg leading-relaxed ${theme.textPrimary} max-w-3xl`}
            >
              “{store.testimonial.quote}”
            </blockquote>
            <figcaption className="shrink-0 space-y-0.5 lg:text-right">
              <p className={`text-sm font-semibold ${theme.textPrimary}`}>
                {store.testimonial.author}
              </p>
              <p className={`text-xs ${theme.textMuted}`}>
                {store.testimonial.role} · {store.testimonial.organization}
              </p>
            </figcaption>
          </figure>
        </div>
      </section>

      <footer className={`border-t ${theme.borderHairline} ${theme.pageBg} py-12`}>
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
          <div className="space-y-1">
            <p className={`${theme.displayFont} text-lg font-semibold ${theme.textPrimary}`}>
              {store.brandName}
            </p>
            <p className={`text-xs sm:text-sm ${theme.textMuted}`}>
              {store.isHospitality ? (
                <span>{store.sectorLabel} · Reserva directa con cancelación flexible 48 h</span>
              ) : store.isAcademy ? (
                <span>{store.sectorLabel} · Laboratorios cloud y certificado verificable</span>
              ) : (
                <>
                  {store.sectorLabel} · Envío gratis desde{' '}
                  <span className="font-mono-tabular">
                    {store.currencySymbol}
                    {store.freeShippingThreshold.toLocaleString('es-MX')}
                  </span>
                </>
              )}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-5 text-sm">
            {STORE_LIST.map((model) => (
              <button
                key={model.id}
                type="button"
                onClick={() => {
                  onSelectStore(model.id);
                  window.scrollTo({ top: 0, behavior: 'smooth' });
                }}
                className={`whitespace-nowrap shrink-0 transition-colors ${theme.accentRing} focus-visible:outline-none rounded ${
                  model.id === store.id
                    ? `font-semibold ${theme.textPrimary}`
                    : `${theme.textMuted} hover:underline underline-offset-4`
                }`}
              >
                {model.orderLabel}. {model.shortLabel}
              </button>
            ))}

            <button
              type="button"
              onClick={onOpenPalette}
              className={`whitespace-nowrap shrink-0 underline underline-offset-4 ${theme.accentTextOnSurface} ${theme.accentRing} focus-visible:outline-none rounded`}
            >
              Paleta de color
            </button>
          </div>
        </div>
      </footer>
    </>
  );
}
