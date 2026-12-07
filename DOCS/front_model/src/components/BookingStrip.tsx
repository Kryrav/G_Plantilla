import { Calendar, MapPin, Moon, Users } from 'lucide-react';
import { StoreModel } from '../types/store';

interface BookingStripProps {
  store: StoreModel;
  checkInDate: string;
  nights: number;
  guests: number;
  destination: string;
  onChangeCheckIn: (value: string) => void;
  onChangeNights: (value: number) => void;
  onChangeGuests: (value: number) => void;
  onChangeDestination: (value: string) => void;
}

export function BookingStrip({
  store,
  checkInDate,
  nights,
  guests,
  destination,
  onChangeCheckIn,
  onChangeNights,
  onChangeGuests,
  onChangeDestination,
}: BookingStripProps) {
  const { theme } = store;

  return (
    <section
      aria-label="Buscador de disponibilidad"
      className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 lg:pb-16"
    >
      <div
        className={`p-5 sm:p-6 border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end`}
      >
        <div className="space-y-1.5">
          <label
            htmlFor="booking-destination"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <MapPin className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Destino</span>
          </label>
          <select
            id="booking-destination"
            value={destination}
            onChange={(e) => onChangeDestination(e.target.value)}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            {store.categories.map((cat) => (
              <option key={cat} value={cat}>
                {cat === 'Todos' ? 'Todos los destinos' : cat}
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <label
            htmlFor="booking-checkin"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <Calendar className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Llegada</span>
          </label>
          <input
            id="booking-checkin"
            type="date"
            value={checkInDate}
            onChange={(e) => onChangeCheckIn(e.target.value)}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm font-mono-tabular border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          />
        </div>

        <div className="space-y-1.5">
          <label
            htmlFor="booking-nights"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <Moon className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Duración</span>
          </label>
          <select
            id="booking-nights"
            value={nights}
            onChange={(e) => onChangeNights(Number(e.target.value))}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm font-mono-tabular border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            {[1, 2, 3, 4, 5, 7, 10, 14].map((count) => (
              <option key={count} value={count}>
                {count} {count === 1 ? 'noche' : 'noches'}
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <label
            htmlFor="booking-guests"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <Users className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Huéspedes</span>
          </label>
          <select
            id="booking-guests"
            value={guests}
            onChange={(e) => onChangeGuests(Number(e.target.value))}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm font-mono-tabular border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            {[1, 2, 3, 4].map((num) => (
              <option key={num} value={num}>
                {num} {num === 1 ? 'huésped' : 'huéspedes'}
              </option>
            ))}
          </select>
        </div>

        <a
          href="#catalogo"
          className={`w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] text-sm font-medium whitespace-nowrap ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
        >
          Ver disponibilidad
        </a>
      </div>
    </section>
  );
}
