import { cn } from "@/lib/utils"

function Skeleton({
  className,
  ...props
}: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={cn("animate-pulse rounded-lg bg-[hsl(var(--surface-3))]", className)}
      {...props}
    />
  )
}

export { Skeleton }
