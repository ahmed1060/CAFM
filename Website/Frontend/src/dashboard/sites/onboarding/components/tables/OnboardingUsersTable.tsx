import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, Flex, Icon } from "@chakra-ui/react";
import { LuPencil, LuTrash2 } from "react-icons/lu";
import type { UsersType } from "@/dashboard/users/types/users.types";
import { UserInfo } from "@/core/components/layout/UserInfo/userInfo";
import { statusColorMap, UserRole } from "@/dashboard/users/utils/user.constants";
import type { MetaType } from "@/core/types/types";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";
import { enumLabel } from "@/core/utils/enumLabels";

interface OnboardingUsersTableProps {
  users: UsersType[];
  isLoading: boolean;
  meta?: MetaType;
  onPageChange: (page: number) => void;
  onPageSizeChange: (value: string) => void;
  onSearch: (value: string) => void;
  onEdit: (user: UsersType) => void;
  onDelete: (user: UsersType) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function OnboardingUsersTable({
  users,
  meta,
  isLoading,
  onPageChange,
  onPageSizeChange,
  onSearch,
  onEdit,
  onDelete,
  tableHeadingSlot,
}: OnboardingUsersTableProps) {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("users");
  const { t: tCore } = useTranslation();

  const columns: ColumnProps<UsersType>[] = [
    {
      id: "user-account",
      name: t("table.user"),
      render: (user) => (
        <UserInfo
          name={user.full_name || "N/A"}
          email={user.email || "A/N"}
          role={user.role || "A/N"}
        />
      ),
    },
    {
      id: "role",
      name: t("table.role"),
      render: (user) => (
        <Badge
          colorPalette={UserRole[user.role as keyof typeof UserRole]}
          variant="subtle"
          rounded="lg"
          px={3}
          py={0.5}
        >
          {user.role || "A/N"}
        </Badge>
      ),
    },
    {
      id: "status",
      name: t("table.status"),
      render: (user) => (
        <Badge
          colorPalette={statusColorMap[user.status] || "gray"}
          variant="subtle"
          rounded="lg"
          px={3}
          py={0.5}
        >
          {enumLabel("user_status", user.status, "A/N")}
        </Badge>
      ),
    },
    {
      id: "actions",
      name: t("table.action"),
      props: {
        textAlign: "center",
      },
      render: (user) => (
        <Flex justify={"center"} gap={2}>
          {checkPermission("users.edit") && (
            <Button aria-label={a11yLabel("edit")}
              variant="outline"
              size="sm"
              onClick={() => onEdit(user)}
              title={tCore("actions.edit")}
            >
              <Icon as={LuPencil} />
            </Button>
          )}
          {checkPermission("users.delete") && (
            <Button aria-label={a11yLabel("delete")}
              variant="outline"
              colorPalette="red"
              size="sm"
              onClick={() => onDelete(user)}
              title={tCore("actions.delete")}
            >
              <Icon as={LuTrash2} />
            </Button>
          )}
        </Flex>
      ),
    },
  ];

  return (
    <BaseTable<UsersType>
      columns={columns}
      items={users}
      isLoading={isLoading}
      tableHeadingSlot={tableHeadingSlot}
      length={meta?.total || 0}
      pageSize={meta?.per_page || 10}
      page={meta?.current_page || 1}
      onPageChange={onPageChange}
      onChangePageSize={onPageSizeChange}
      onSearch={onSearch}
    />
  );
}
