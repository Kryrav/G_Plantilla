import { Clock, Layers, SlidersHorizontal, Terminal } from 'lucide-react';
import { StoreModel } from '../types/store';

interface AcademyStripProps {
  store: StoreModel;
  track: string;
  level: string;
  weeklyHours: number;
  matchingCoursesCount: number;
  onChangeTrack: (value: string) => void;
  onChangeLevel: (value: string) => void;
  onChangeWeeklyHours: (value: number) => void;
}

export function AcademyStrip({
  store,
  track,
  level,
  weeklyHours,
  matchingCoursesCount,
  onChangeTrack,
  onChangeLevel,
  onChangeWeeklyHours,
}: AcademyStripProps) {
  const { theme } = store;

  const matchingCourses = store.products.filter((course) => {
    const matchesTrack = track === 'Todos' || course.category === track;
    const matchesLevel = level === 'Todos' || course.level === level;
    return matchesTrack && matchesLevel;
  });

  const avgHours =
    matchingCourses.length > 0
      ? Math.round(
          matchingCourses.reduce((sum, c) => sum + (c.hours ?? 40), 0) /
            matchingCourses.length
        )
      : 42;
  const estimatedWeeks = Math.max(1, Math.ceil(avgHours / weeklyHours));

  return (
    <section
      aria-label="Planificador de ruta de aprendizaje"
      className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12 lg:pb-16"
    >
      <div
        className={`p-5 sm:p-6 border ${theme.borderHairline} ${theme.surfaceBg} ${theme.radiusCard} grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end`}
      >
        <div className="space-y-1.5">
          <label
            htmlFor="academy-track"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <Terminal className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Especialidad</span>
          </label>
          <select
            id="academy-track"
            value={track}
            onChange={(e) => onChangeTrack(e.target.value)}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            {store.categories.map((cat) => (
              <option key={cat} value={cat}>
                {cat === 'Todos' ? 'Todas las rutas' : cat}
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <label
            htmlFor="academy-level"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <Layers className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Nivel técnico</span>
          </label>
          <select
            id="academy-level"
            value={level}
            onChange={(e) => onChangeLevel(e.target.value)}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            <option value="Todos">Todos los niveles</option>
            <option value="Inicial">Inicial</option>
            <option value="Intermedio">Intermedio</option>
            <option value="Avanzado">Avanzado</option>
          </select>
        </div>

        <div className="space-y-1.5">
          <label
            htmlFor="academy-hours"
            className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}
          >
            <SlidersHorizontal className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Dedicación semanal</span>
          </label>
          <select
            id="academy-hours"
            value={weeklyHours}
            onChange={(e) => onChangeWeeklyHours(Number(e.target.value))}
            className={`w-full px-3 py-2.5 min-h-[44px] text-sm font-mono-tabular border ${theme.inputBg} ${theme.radiusControl} ${theme.accentRing} focus-visible:outline-none`}
          >
            {[4, 6, 8, 12, 16].map((h) => (
              <option key={h} value={h}>
                {h} horas / semana
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <p className={`flex items-center gap-1.5 text-xs font-medium ${theme.textMuted}`}>
            <Clock className="w-3.5 h-3.5" aria-hidden="true" />
            <span>Cierre estimado</span>
          </p>
          <div
            className={`px-3.5 py-2.5 min-h-[44px] flex items-center justify-between border ${theme.borderHairline} ${theme.surfaceMuted} ${theme.radiusControl}`}
          >
            <span className={`text-sm font-semibold font-mono-tabular ${theme.textPrimary}`}>
              ~{estimatedWeeks} {estimatedWeeks === 1 ? 'semana' : 'semanas'}
            </span>
            <span className={`text-xs font-mono-tabular ${theme.textMuted}`}>
              {avgHours} h prom.
            </span>
          </div>
        </div>

        <a
          href="#catalogo"
          className={`w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] text-sm font-medium whitespace-nowrap ${theme.accentBg} ${theme.accentBgHover} ${theme.accentText} ${theme.radiusControl} transition-colors duration-150 ${theme.accentRing} focus-visible:outline-none`}
        >
          Ver {matchingCoursesCount} {matchingCoursesCount === 1 ? 'curso' : 'cursos'}
        </a>
      </div>
    </section>
  );
}
