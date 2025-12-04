import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

const rows = [
  "Manage customer and admin accounts",
  "Role-based access and permissions",
  "Session and security signals",
];

export default function UsersPage() {
  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">Users</h1>
        <p className="text-muted-foreground">All user accounts with roles, sessions, and access controls.</p>
      </div>
      <Card className="border border-border bg-card shadow-sm">
        <CardHeader>
          <CardTitle className="text-base font-semibold text-foreground">User management</CardTitle>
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
