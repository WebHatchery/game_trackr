import { useEffect, useState } from 'react';
import { fetchHealth } from '../api/health';
import type { HealthResponse } from '../types';

export function HomePage() {
  const [health, setHealth] = useState<HealthResponse | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;

    const loadHealth = async () => {
      try {
        const nextHealth = await fetchHealth();
        if (active) {
          setHealth(nextHealth);
        }
      } catch (requestError) {
        if (active) {
          setError(
            requestError instanceof Error
              ? requestError.message
              : 'Failed to load API health.',
          );
        }
      }
    };

    void loadHealth();

    return () => {
      active = false;
    };
  }, []);

  return (
    <main
      style={{
        minHeight: '100vh',
        display: 'grid',
        placeItems: 'center',
        padding: '2rem',
      }}
    >
      <section
        style={{
          width: 'min(720px, 100%)',
          padding: '2rem',
          borderRadius: '24px',
          background: 'rgba(255,255,255,0.86)',
          border: '1px solid rgba(23,32,51,0.08)',
          boxShadow: '0 24px 80px rgba(23,32,51,0.12)',
        }}
      >
        <p style={{ margin: 0, color: '#5a6981', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
          WebHatchery Template
        </p>
        <h1 style={{ margin: '0.5rem 0 1rem', fontSize: 'clamp(2rem, 4vw, 3.25rem)' }}>
          {import.meta.env.VITE_APP_NAME || 'Template App'}
        </h1>
        <p style={{ margin: '0 0 1.5rem', color: '#3f4b61' }}>
          This starter includes a React frontend, a PHP backend, a shared publish wrapper,
          and the environment file layout used by the other apps in this folder.
        </p>

        <div
          style={{
            padding: '1rem 1.25rem',
            borderRadius: '16px',
            background: '#eef4ff',
            border: '1px solid #d7e4ff',
          }}
        >
          <strong>API health</strong>
          <p style={{ margin: '0.5rem 0 0' }}>
            {health
              ? `Status: ${health.status} | Service: ${health.service} | Version: ${health.version}`
              : error || 'Checking backend health...'}
          </p>
        </div>
      </section>
    </main>
  );
}
