type ResultMeterProps = {
  subScale: string;
  score: number;
  maxScore: number;
  interpretation: string;
};

/**
 * CMP-004. Satu meter per subskala. Warna bukan satu-satunya penanda: ada teks setara
 * (aria-label, serta tingkat dan skor yang ditulis halaman di atas meter).
 */
export default function ResultMeter({ subScale, score, maxScore, interpretation }: ResultMeterProps) {
  const ratio = maxScore > 0 ? Math.min(score / maxScore, 1) : 0;
  const percent = score > 0 ? Math.max(ratio * 100, 4) : 0;
  const label = `${subScale}: skor ${score} dari ${maxScore}, ${interpretation}`;

  return (
    <svg role="img" aria-label={label} width="100%" height="10" className="block">
      <rect width="100%" height="10" rx="5" className="fill-border" />
      {percent > 0 ? <rect width={`${percent}%`} height="10" rx="5" className="fill-mood-purple" /> : null}
    </svg>
  );
}
