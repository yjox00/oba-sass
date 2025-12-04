import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

const rows = [
  "Support queues and assignment",
  "SLA tracking and response times",
  "Recent conversations and escalations",
];

export default function TicketsPage() {
  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">Customer Service Tickets</h1>
        <p className="text-muted-foreground">Handle customer support requests with clear queues and SLAs.</p>
      </div>
      <Card className="border border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle className="text-base font-semibold text-foreground">Support operations</CardTitle>
        </CardHeader>
        <CardContent>
          <ul className="space-y-1 text-sm text-muted-foreground">
            {rows.map((item) => (
              <li key={item} className="flex items-center gap-2">
                <span className="text-primary">•</span>
                <span>{item}</span>
              </li>
            ))}
          </ul>
        </CardContent>
      </Card>
    </section>
  );
}
