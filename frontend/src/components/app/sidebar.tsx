import Link from "next/link";
import { Logo } from "@/components/app/logo";
import { SidebarNav } from "@/components/app/sidebar-nav";

export function Sidebar() {
  return (
    <aside className="fixed inset-y-0 left-0 hidden w-64 flex-col border-r bg-sidebar md:flex">
      <div className="flex h-16 items-center border-b px-5">
        <Link href="/studio" aria-label="PromptStudio home">
          <Logo />
        </Link>
      </div>
      <div className="flex-1 overflow-y-auto">
        <SidebarNav />
      </div>
    </aside>
  );
}
