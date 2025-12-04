'use client';

import { useEffect, useState } from 'react';
import { signIn } from 'next-auth/react';
import { useRouter, useSearchParams } from 'next/navigation';
import { Loader2 } from 'lucide-react';

export default function MagicLoginPage() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const token = searchParams.get('token');
  const redirectUrl = searchParams.get('redirect') || '/user';
  const [error, setError] = useState<string | null>(() =>
    token ? null : "Invalid login link.",
  );

  useEffect(() => {
    if (!token) return;

    const login = async () => {
      try {
        const result = await signIn('credentials', {
          token,
          redirect: false,
        });

        if (result?.error) {
          setError('Login failed. The link may have expired.');
        } else {
          router.push(redirectUrl);
        }
      } catch {
        setError('An unexpected error occurred.');
      }
    };

    login();
  }, [token, redirectUrl, router]);

  if (error) {
    return (
      <div className="flex min-h-screen flex-col items-center justify-center bg-[#030014] text-white">
        <div className="rounded-2xl border border-white/10 bg-white/5 p-8 backdrop-blur">
          <h1 className="mb-4 text-xl font-bold text-red-400">Login Failed</h1>
          <p className="mb-6 text-white/70">{error}</p>
          <button
            onClick={() => router.push('/login')}
            className="rounded-lg bg-indigo-600 px-6 py-2 font-semibold text-white hover:bg-indigo-500"
          >
            Go to Login
          </button>
        </div>
      </div>
    );
  }

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-[#030014] text-white">
      <div className="flex flex-col items-center space-y-4">
        <Loader2 className="h-12 w-12 animate-spin text-indigo-500" />
        <p className="text-lg font-medium text-white/80">Logging you in...</p>
      </div>
    </div>
  );
}
