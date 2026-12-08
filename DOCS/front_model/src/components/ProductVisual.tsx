import { useState } from 'react';
import { ArtworkVariant, StoreId } from '../types/store';

interface ProductVisualProps {
  image?: string;
  imagePosition?: string;
  artwork: ArtworkVariant;
  storeId: StoreId;
  alt: string;
  className?: string;
  isHero?: boolean;
}

function BespokeStudioArtwork({
  artwork,
  storeId,
}: {
  artwork: ArtworkVariant;
  storeId: StoreId;
}) {
  if (storeId === 'computadoras') {
    return (
      <div className="relative w-full h-full bg-[#121720] flex items-center justify-center overflow-hidden p-8">
        <div
          className="absolute inset-0 opacity-40"
          style={{
            backgroundImage:
              'radial-gradient(circle at 70% 25%, rgba(37, 99, 235, 0.22), transparent 55%), linear-gradient(180deg, rgba(255,255,255,0.03) 0%, transparent 100%)',
          }}
        />
        {artwork === 'pc-monitor' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="44" y="24" width="272" height="156" rx="8" fill="#1D2532" stroke="#3B495E" strokeWidth="2" />
            <rect x="54" y="34" width="252" height="136" rx="4" fill="#0B0F15" />
            <rect x="70" y="50" width="108" height="104" rx="3" fill="#141C27" stroke="#253245" />
            <rect x="188" y="50" width="102" height="48" rx="3" fill="#17243A" stroke="#2563EB" strokeOpacity="0.6" />
            <rect x="188" y="106" width="102" height="48" rx="3" fill="#141C27" stroke="#253245" />
            <line x1="84" y1="70" x2="150" y2="70" stroke="#60A5FA" strokeWidth="2" strokeLinecap="round" />
            <line x1="84" y1="86" x2="162" y2="86" stroke="#475569" strokeWidth="2" strokeLinecap="round" />
            <line x1="84" y1="100" x2="144" y2="100" stroke="#475569" strokeWidth="2" strokeLinecap="round" />
            <path d="M164 180 L196 180 L204 212 L156 212 Z" fill="#2A3444" />
            <rect x="128" y="210" width="104" height="7" rx="3.5" fill="#3B495E" />
          </svg>
        )}
        {artwork === 'pc-gpu' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="52" y="56" width="256" height="128" rx="10" fill="#1B222E" stroke="#39475C" strokeWidth="2" />
            <rect x="68" y="72" width="136" height="96" rx="6" fill="#0E131B" stroke="#283446" />
            {[0, 1, 2, 3, 4, 5, 6, 7].map((i) => (
              <rect key={i} x={78 + i * 15} y="82" width="6" height="76" rx="2" fill="#2A3648" />
            ))}
            <circle cx="252" cy="120" r="34" fill="#111722" stroke="#3B495E" strokeWidth="2" />
            <circle cx="252" cy="120" r="10" fill="#2563EB" />
            <rect x="70" y="192" width="220" height="6" rx="3" fill="#090C10" />
          </svg>
        )}
        {(artwork === 'pc-laptop' || artwork === 'pc-keyboard') && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="68" y="34" width="224" height="142" rx="8" fill="#1D2532" stroke="#3A485E" strokeWidth="2" />
            <rect x="78" y="44" width="204" height="122" rx="4" fill="#0B0F15" />
            <rect x="94" y="64" width="76" height="82" rx="3" fill="#151D29" />
            <rect x="180" y="64" width="86" height="36" rx="3" fill="#1A2942" />
            <rect x="180" y="110" width="86" height="36" rx="3" fill="#151D29" />
            <path d="M40 180 L320 180 L306 198 L54 198 Z" fill="#2C3647" stroke="#475569" strokeWidth="1.5" />
            <rect x="150" y="185" width="60" height="4" rx="2" fill="#60A5FA" />
          </svg>
        )}
      </div>
    );
  }

  if (storeId === 'abarrotes') {
    return (
      <div className="relative w-full h-full bg-[#EDF2EA] flex items-center justify-center overflow-hidden p-8">
        <div
          className="absolute inset-0 opacity-60"
          style={{
            backgroundImage:
              'radial-gradient(circle at 25% 20%, rgba(27, 94, 60, 0.1), transparent 55%)',
          }}
        />
        {artwork === 'grocery-bakery' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[290px] h-auto relative z-10" aria-hidden="true">
            <ellipse cx="180" cy="186" rx="118" ry="18" fill="#DCE5D7" />
            <path
              d="M72 164 C72 98 118 68 180 68 C242 68 288 98 288 164 C288 178 272 184 180 184 C88 184 72 178 72 164 Z"
              fill="#C79258"
              stroke="#8C5D2D"
              strokeWidth="2"
            />
            <path d="M126 88 Q166 116 146 154" fill="none" stroke="#F6EFE4" strokeWidth="5" strokeLinecap="round" />
            <path d="M174 82 Q212 114 196 154" fill="none" stroke="#F6EFE4" strokeWidth="5" strokeLinecap="round" />
            <path d="M222 92 Q248 118 238 150" fill="none" stroke="#F6EFE4" strokeWidth="4" strokeLinecap="round" />
            <circle cx="104" cy="144" r="3" fill="#F7F9F5" opacity="0.8" />
            <circle cx="252" cy="134" r="2.5" fill="#F7F9F5" opacity="0.8" />
          </svg>
        )}
        {artwork === 'grocery-olive' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[290px] h-auto relative z-10" aria-hidden="true">
            <ellipse cx="180" cy="196" rx="96" ry="14" fill="#DCE5D7" />
            <rect x="116" y="88" width="68" height="106" rx="18" fill="#D99B29" stroke="#9A6B16" strokeWidth="2" />
            <rect x="122" y="76" width="56" height="14" rx="4" fill="#1B5E3C" />
            <rect x="126" y="118" width="48" height="44" rx="4" fill="#F7F9F5" />
            <line x1="136" y1="136" x2="164" y2="136" stroke="#14261C" strokeWidth="2" />
            <line x1="140" y1="148" x2="160" y2="148" stroke="#556E5E" strokeWidth="2" />
            <path d="M214 194 L214 102 L226 84 L226 52 L242 52 L242 84 L254 102 L254 194 Z" fill="#1E4B33" stroke="#14261C" strokeWidth="2" />
            <rect x="220" y="122" width="28" height="44" rx="2" fill="#F7F9F5" />
          </svg>
        )}
        {(artwork === 'grocery-produce' || artwork === 'grocery-coffee') && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[290px] h-auto relative z-10" aria-hidden="true">
            <ellipse cx="180" cy="194" rx="108" ry="14" fill="#DCE5D7" />
            <rect x="92" y="64" width="84" height="126" rx="8" fill="#DFD5C5" stroke="#A6967D" strokeWidth="2" />
            <rect x="106" y="96" width="56" height="58" rx="4" fill="#F7F9F5" />
            <circle cx="134" cy="118" r="10" fill="#1B5E3C" />
            <line x1="118" y1="140" x2="150" y2="140" stroke="#14261C" strokeWidth="2" />
            <rect x="192" y="88" width="78" height="102" rx="8" fill="#1B5E3C" stroke="#14261C" strokeWidth="2" />
            <rect x="206" y="114" width="50" height="44" rx="4" fill="#EDF2EA" />
            <line x1="216" y1="132" x2="246" y2="132" stroke="#14261C" strokeWidth="2" />
            <line x1="220" y1="144" x2="242" y2="144" stroke="#556E5E" strokeWidth="2" />
          </svg>
        )}
      </div>
    );
  }

  if (storeId === 'hotel') {
    return (
      <div className="relative w-full h-full bg-[#ECEAE4] flex items-center justify-center overflow-hidden p-8">
        <div
          className="absolute inset-0 opacity-70"
          style={{
            backgroundImage:
              'radial-gradient(circle at 75% 20%, rgba(30, 58, 95, 0.12), transparent 55%)',
          }}
        />
        {artwork === 'hotel-loft' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="48" y="34" width="264" height="170" rx="6" fill="#F8F7F4" stroke="#C9C3B8" strokeWidth="2" />
            <rect x="64" y="48" width="110" height="114" fill="#DCE5EE" stroke="#1E3A5F" strokeWidth="1.5" />
            <line x1="119" y1="48" x2="119" y2="162" stroke="#1E3A5F" strokeWidth="1.5" />
            <line x1="64" y1="105" x2="174" y2="105" stroke="#1E3A5F" strokeWidth="1.5" />
            <rect x="192" y="112" width="104" height="50" rx="4" fill="#D8CFC2" stroke="#9B9283" strokeWidth="1.5" />
            <rect x="200" y="96" width="88" height="22" rx="4" fill="#1E3A5F" />
            <rect x="192" y="54" width="46" height="32" rx="2" fill="#E6E1D8" stroke="#B6AEA1" />
            <line x1="48" y1="176" x2="312" y2="176" stroke="#B6AEA1" strokeWidth="1.5" />
          </svg>
        )}
        {artwork === 'hotel-cabin' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <line x1="42" y1="186" x2="318" y2="186" stroke="#ACA599" strokeWidth="2" />
            <polygon points="74,186 98,118 122,186" fill="#4E6659" opacity="0.65" />
            <polygon points="248,186 270,112 292,186" fill="#4E6659" opacity="0.65" />
            <path d="M106 186 L106 102 L180 56 L254 102 L254 186 Z" fill="#F8F7F4" stroke="#1A1918" strokeWidth="2" />
            <rect x="132" y="106" width="96" height="80" fill="#1E3A5F" />
            <line x1="180" y1="106" x2="180" y2="186" stroke="#F6F5F2" strokeWidth="2" />
            <line x1="132" y1="146" x2="228" y2="146" stroke="#F6F5F2" strokeWidth="2" />
            <rect x="218" y="60" width="16" height="30" fill="#7D766B" />
          </svg>
        )}
        {(artwork === 'hotel-villa' || artwork === 'hotel-suite') && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="52" y="42" width="256" height="156" rx="8" fill="#F8F7F4" stroke="#C9C3B8" strokeWidth="2" />
            <path d="M80 156 L80 96 C80 76 100 66 122 66 C144 66 164 76 164 96 L164 156 Z" fill="#DCE5EE" stroke="#1E3A5F" strokeWidth="1.5" />
            <rect x="184" y="114" width="100" height="44" rx="4" fill="#FFFFFF" stroke="#B9B2A6" strokeWidth="1.5" />
            <rect x="184" y="138" width="100" height="20" rx="3" fill="#1E3A5F" />
            <rect x="196" y="100" width="32" height="16" rx="4" fill="#ECEAE4" stroke="#B9B2A6" />
            <rect x="236" y="100" width="32" height="16" rx="4" fill="#ECEAE4" stroke="#B9B2A6" />
          </svg>
        )}
      </div>
    );
  }

  if (storeId === 'academia') {
    return (
      <div className="relative w-full h-full bg-[#E9EFF5] flex items-center justify-center overflow-hidden p-8">
        <div
          className="absolute inset-0 opacity-60"
          style={{
            backgroundImage:
              'linear-gradient(90deg, rgba(15,110,110,0.06) 1px, transparent 1px), linear-gradient(rgba(15,110,110,0.06) 1px, transparent 1px)',
            backgroundSize: '20px 20px',
          }}
        />
        {artwork === 'academy-cloud' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="44" y="42" width="84" height="52" rx="6" fill="#FFFFFF" stroke="#0F6E6E" strokeWidth="2" />
            <rect x="138" y="94" width="84" height="52" rx="6" fill="#0F6E6E" />
            <rect x="232" y="42" width="84" height="52" rx="6" fill="#FFFFFF" stroke="#94ABC2" strokeWidth="2" />
            <rect x="232" y="146" width="84" height="52" rx="6" fill="#FFFFFF" stroke="#94ABC2" strokeWidth="2" />
            <line x1="128" y1="68" x2="180" y2="94" stroke="#0F172A" strokeWidth="1.5" />
            <line x1="222" y1="108" x2="232" y2="74" stroke="#0F172A" strokeWidth="1.5" />
            <line x1="222" y1="132" x2="232" y2="168" stroke="#0F172A" strokeWidth="1.5" />
            <circle cx="86" cy="68" r="7" fill="#0F6E6E" />
            <rect x="154" y="114" width="52" height="12" rx="3" fill="#E9EFF5" />
            <line x1="248" y1="68" x2="300" y2="68" stroke="#334155" strokeWidth="2" strokeLinecap="round" />
            <line x1="248" y1="172" x2="294" y2="172" stroke="#334155" strokeWidth="2" strokeLinecap="round" />
          </svg>
        )}
        {artwork === 'academy-db' && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <ellipse cx="122" cy="70" rx="54" ry="18" fill="#0F6E6E" />
            <path d="M68 70 L68 164 C68 174 92 182 122 182 C152 182 176 174 176 164 L176 70" fill="#FFFFFF" stroke="#0F6E6E" strokeWidth="2" />
            <ellipse cx="122" cy="116" rx="54" ry="14" fill="none" stroke="#94ABC2" strokeWidth="1.5" />
            <rect x="202" y="54" width="106" height="132" rx="6" fill="#FFFFFF" stroke="#94ABC2" strokeWidth="2" />
            <line x1="218" y1="80" x2="290" y2="80" stroke="#0F6E6E" strokeWidth="3" strokeLinecap="round" />
            <line x1="218" y1="104" x2="278" y2="104" stroke="#64748B" strokeWidth="2" strokeLinecap="round" />
            <line x1="218" y1="126" x2="286" y2="126" stroke="#64748B" strokeWidth="2" strokeLinecap="round" />
            <line x1="218" y1="148" x2="266" y2="148" stroke="#64748B" strokeWidth="2" strokeLinecap="round" />
          </svg>
        )}
        {(artwork === 'academy-code' || artwork === 'academy-linux') && (
          <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
            <rect x="48" y="38" width="264" height="164" rx="8" fill="#0F172A" stroke="#334155" strokeWidth="2" />
            <rect x="48" y="38" width="264" height="28" rx="8" fill="#1E293B" />
            <circle cx="68" cy="52" r="4" fill="#64748B" />
            <circle cx="84" cy="52" r="4" fill="#64748B" />
            <circle cx="100" cy="52" r="4" fill="#0F6E6E" />
            <line x1="72" y1="92" x2="144" y2="92" stroke="#2DD4BF" strokeWidth="3" strokeLinecap="round" />
            <line x1="92" y1="114" x2="218" y2="114" stroke="#94A3B8" strokeWidth="2.5" strokeLinecap="round" />
            <line x1="92" y1="136" x2="196" y2="136" stroke="#64748B" strokeWidth="2.5" strokeLinecap="round" />
            <line x1="72" y1="158" x2="244" y2="158" stroke="#2DD4BF" strokeWidth="2.5" strokeLinecap="round" />
            <line x1="72" y1="178" x2="162" y2="178" stroke="#475569" strokeWidth="2.5" strokeLinecap="round" />
          </svg>
        )}
      </div>
    );
  }

  return (
    <div className="relative w-full h-full bg-[#E8EAEF] flex items-center justify-center overflow-hidden p-8">
      <div
        className="absolute inset-0 opacity-60"
        style={{
          backgroundImage:
            'linear-gradient(90deg, rgba(22,25,29,0.04) 1px, transparent 1px), linear-gradient(rgba(22,25,29,0.04) 1px, transparent 1px)',
          backgroundSize: '24px 24px',
        }}
      />
      {artwork === 'hardware-laser' && (
        <svg viewBox="0 0 360 240" className="w-full max-w-[290px] h-auto relative z-10" aria-hidden="true">
          <rect x="128" y="34" width="104" height="172" rx="12" fill="#232830" stroke="#16191D" strokeWidth="2" />
          <rect x="142" y="50" width="76" height="62" rx="6" fill="#DCE6E3" stroke="#4B5563" strokeWidth="1.5" />
          <text x="180" y="86" textAnchor="middle" fill="#16191D" fontSize="18" fontFamily="IBM Plex Mono, monospace" fontWeight="600">
            14.28m
          </text>
          <circle cx="180" cy="142" r="14" fill="#B84B14" />
          <rect x="146" y="168" width="26" height="14" rx="3" fill="#464E59" />
          <rect x="188" y="168" width="26" height="14" rx="3" fill="#464E59" />
          <line x1="180" y1="34" x2="180" y2="14" stroke="#B84B14" strokeWidth="2.5" strokeDasharray="4 3" />
        </svg>
      )}
      {artwork === 'hardware-saw' && (
        <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
          <circle cx="184" cy="146" r="54" fill="#CBD2DA" stroke="#4B5563" strokeWidth="3" strokeDasharray="10 4" />
          <circle cx="184" cy="146" r="14" fill="#16191D" />
          <path d="M112 138 C112 82 152 56 206 56 C248 56 266 84 266 138 Z" fill="#232830" stroke="#16191D" strokeWidth="2" />
          <rect x="150" y="76" width="56" height="22" rx="6" fill="#B84B14" />
          <rect x="74" y="156" width="218" height="12" rx="3" fill="#6B7280" stroke="#16191D" strokeWidth="1.5" />
        </svg>
      )}
      {(artwork === 'hardware-drill' || artwork === 'hardware-wrench') && (
        <svg viewBox="0 0 360 240" className="w-full max-w-[300px] h-auto relative z-10" aria-hidden="true">
          <rect x="92" y="64" width="144" height="54" rx="10" fill="#232830" stroke="#16191D" strokeWidth="2" />
          <rect x="236" y="74" width="34" height="34" rx="4" fill="#B84B14" />
          <rect x="270" y="82" width="22" height="18" rx="3" fill="#525B66" />
          <path d="M138 118 L178 118 L166 184 L126 184 Z" fill="#2F3640" stroke="#16191D" strokeWidth="2" />
          <rect x="110" y="182" width="84" height="24" rx="5" fill="#16191D" />
          <rect x="122" y="188" width="24" height="6" rx="2" fill="#B84B14" />
        </svg>
      )}
    </div>
  );
}

export function ProductVisual({
  image,
  imagePosition = 'object-center',
  artwork,
  storeId,
  alt,
  className = '',
  isHero = false,
}: ProductVisualProps) {
  const [hasError, setHasError] = useState(false);

  if (!image || hasError) {
    return (
      <div className={`w-full h-full ${className}`} role="img" aria-label={alt}>
        <BespokeStudioArtwork artwork={artwork} storeId={storeId} />
      </div>
    );
  }

  return (
    <div className={`relative w-full h-full overflow-hidden ${className}`}>
      <img
        src={image}
        alt={alt}
        referrerPolicy="no-referrer"
        onError={() => setHasError(true)}
        className={`w-full h-full object-cover ${imagePosition} ${
          isHero ? 'transition-transform duration-500 ease-out' : 'transition-transform duration-300 ease-out group-hover:scale-[1.03]'
        }`}
      />
    </div>
  );
}
