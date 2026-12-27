import { Link } from '@inertiajs/react';
import type { ChatSuggestion } from '@/lib/relaxmate';

const CHIP = 'inline-flex min-h-9 items-center rounded-full border border-border bg-card px-4 text-sm text-text hover:bg-surface-alt';

/**
 * CMP-019. Saran tindakan di bawah balasan sesuai intent (FR-029), sebagai tombol pil.
 * Saran darurat (`escalate_crisis`) tidak ditampilkan di sini: tempatnya digantikan `CrisisCard`.
 */
export default function SuggestionCard({ suggestion }: { suggestion: ChatSuggestion }) {
  if (suggestion.type === 'escalate_crisis') {
    return null;
  }

  return (
    <div className="flex flex-wrap gap-2.5">
      {suggestion.type === 'recommend_support' ? (
        <>
          <Link href="/app/mood" className={CHIP}>
            Catat perasaan
          </Link>
          <Link href="/app/asesmen" className={CHIP}>
            Lihat asesmen
          </Link>
        </>
      ) : (
        // <a> biasa: Konsultasi adalah halaman Blade.
        <a href="/konsultasi" className={CHIP}>
          Bicara dengan profesional
        </a>
      )}
    </div>
  );
}
