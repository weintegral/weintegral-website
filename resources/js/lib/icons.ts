import {
    ChartColumn,
    BookOpen,
    Check,
    FileText,
    Inbox,
    MessageSquareText,
    UserCheck,
    UsersRound,
    type LucideIcon,
} from "lucide-react";

export const iconMap: Record<string, LucideIcon> = {
    inbox: Inbox,
    "file-text": FileText,
    "message-square-text": MessageSquareText,
    "users-round": UsersRound,
    "chart-column": ChartColumn,
    "book-open": BookOpen,
    check: Check,
    "user-check": UserCheck,
};
