import { NextResponse, type NextRequest } from "next/server";
import { getToken } from "next-auth/jwt";

const publicApiRoutes = ["/api/auth", "/api/checkout", "/api/trials", "/api/test-db", "/api/stores"];

export async function middleware(req: NextRequest) {
  const { pathname } = req.nextUrl;

  if (
    pathname.startsWith("/_next") ||
    pathname.startsWith("/static") ||
    pathname.startsWith("/favicon.ico")
  ) {
    return NextResponse.next();
  }

  const token = await getToken({ req, secret: process.env.NEXTAUTH_SECRET });
  const isApiRoute = pathname.startsWith("/api");
  const isPublicApiRoute = publicApiRoutes.some((route) =>
    pathname.startsWith(route)
  );

  const isAdminPath = pathname.startsWith("/admin") || pathname.startsWith("/api/admin");
  const isUserPath = pathname.startsWith("/user");
  const isDashboard = pathname === "/dashboard" || pathname.startsWith("/dashboard/");

  if (isAdminPath) {
    if (!token || token.role !== "admin") {
      if (isApiRoute) {
        return NextResponse.json({ error: "Admin access required" }, { status: 401 });
      }
      return NextResponse.redirect(new URL("/", req.url));
    }
  }

  if ((isUserPath || isDashboard) && !token) {
    return NextResponse.redirect(new URL("/login", req.url));
  }

  if (isApiRoute && !isPublicApiRoute) {
    if (!token) {
      return NextResponse.json({ error: "Authentication required" }, { status: 401 });
    }

    if (pathname.startsWith("/api/admin") && token.role !== "admin") {
      return NextResponse.json({ error: "Admin access required" }, { status: 401 });
    }
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/admin/:path*", "/user/:path*", "/dashboard/:path*", "/api/:path*"],
};
