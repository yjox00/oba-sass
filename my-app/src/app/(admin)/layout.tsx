import type { ReactNode } from "react";
import Header from "@/components/admin/Header";
import Sidebar from "@/components/admin/Sidebar";

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <div className="flex min-h-screen font-inter bg-[hsl(var(--background))] text-[hsl(var(--foreground))] transition-colors">
      <Sidebar />
      <div className="relative ml-[270px] flex min-h-screen flex-1 flex-col overflow-hidden">
        <div className="pointer-events-none absolute inset-0 -z-10 opacity-80">
          <div className="absolute left-1/2 top-[-120px] h-[320px] w-[320px] -translate-x-1/2 rounded-full bg-[radial-gradient(circle,_rgba(124,58,237,0.22),_transparent_65%)] blur-[180px] dark:bg-[radial-gradient(circle,_rgba(124,58,237,0.25),_transparent_70%)]" />
          <div className="absolute right-10 top-32 h-[260px] w-[260px] rounded-full bg-[radial-gradient(circle,_rgba(56,189,248,0.18),_transparent_70%)] blur-[200px]" />
          <div className="absolute bottom-[-150px] left-24 h-[320px] w-[320px] rounded-full bg-[radial-gradient(circle,_rgba(99,102,241,0.18),_transparent_70%)] blur-[210px]" />
        </div>
        <Header title="SassAI Admin" />
        <main className="relative flex-1 overflow-y-auto px-6 py-10 sm:px-10">
          <div className="mx-auto w-full max-w-[1500px] space-y-10 rounded-[32px] bg-[color-mix(in_srgb,_hsl(var(--card))_92%,_transparent)] p-6 shadow-[0_35px_120px_rgba(15,23,42,0.12)] dark:bg-[color-mix(in_srgb,_hsl(var(--card))_86%,_transparent)] sm:p-10">
            {children}
          </div>
        </main>
      </div>
    </div>
  );
}
