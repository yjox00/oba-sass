import { Skeleton } from "@/components/ui/skeleton";

export default function StoresLoading() {
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <Skeleton className="h-10 w-1/3 rounded-xl" />
        <Skeleton className="h-9 w-24 rounded-xl" />
      </div>
      <div className="rounded-2xl border border-border bg-card p-4 shadow-sm">
        <Skeleton className="mb-4 h-6 w-40 rounded-lg" />
        <div className="space-y-3">
          {[...Array(3)].map((_, idx) => (
            <Skeleton key={idx} className="h-10 w-full rounded-xl" />
          ))}
        </div>
      </div>
    </div>
  );
}
