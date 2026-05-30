import type { ReactNode } from "react";
import { RequireAuth } from "@/components/app/require-auth";
import { Sidebar } from "@/components/app/sidebar";
import { Topbar } from "@/components/app/topbar";

export default function AppLayout({ children }: { children: ReactNode }) {
  return (
    <RequireAuth>
      <div className="min-h-screen">
        <Sidebar />
        <div className="flex min-h-screen flex-col md:pl-64">
          <Topbar />
          <main className="flex-1 px-4 py-6 md:px-8 md:py-8">{children}</main>
        </div>
      </div>
    </RequireAuth>
  );
}
