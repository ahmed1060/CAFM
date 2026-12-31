import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, Flex, Icon, Text, VStack } from "@chakra-ui/react";
import { LuEye, LuPencil, LuTrash2 } from "react-icons/lu";
import { type LocalizedText, type UsersType } from "../types/users.types";
import { UserInfo } from "@/core/components/layout/UserInfo/userInfo";
import { Link, useNavigate } from "react-router";
import { statusColorMap, statusMap, UserRole } from "../utils/user.constants";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useState } from "react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useDeleteUser } from "../hooks/usersMutations";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useTranslation } from "react-i18next";
import { a11yLabel } from "@/core/utils/a11y";

interface UsersProfileTableProps {
  users: UsersType[];
  isLoading: boolean;
  length?: number;
  page: number;
  per_page: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (value: string) => void;
  onSearch: (value: string) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function UsersProfileTable({
  users,
  length,
  page,
  per_page,
  isLoading,
  onPageChange,
  onPageSizeChange,
  onSearch,
  tableHeadingSlot,
}: UsersProfileTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("users");
  const lang = (i18n.language || "en") as keyof LocalizedText;
  const navigate = useNavigate();

  const columns: ColumnProps<UsersType>[] = [
    {
      id: "user-account",
      name: t("table.user"),
      render: (user) =>
        checkPermission("users.view_details") ? (
          <Link to={`/users/${user.id}`}>
            <UserInfo
              name={user.full_name || t("table.na", { defaultValue: "- - -" })}
              email={user.email || t("table.na", { defaultValue: "- - -" })}
              role={user.full_name || "- - -"}
            />
          </Link>
        ) : (
          <UserInfo
            name={user.full_name || t("table.na", { defaultValue: "- - -" })}
            email={user.email || t("table.na", { defaultValue: "- - -" })}
            role={user.full_name || "- - -"}
          />
        ),
    },
    {
      id: "employee-iD",
      name: t("table.employee_id"),
      render: (user) => (
        <Text fontFamily="monospace" fontWeight="medium">
          {user.employee_id || "_ _ _"}
        </Text>
      ),
    },
    {
      id: "contact",
      name: t("table.contact"),
      render: (user) => <Text><bdi>{user.phone || "_ _ _"}</bdi></Text>,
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
          py={0.5}>
          {t(`add_user.role_selection.${user.role || "- - -"}`, {
            defaultValue: user.role,
          })}
        </Badge>
      ),
    },
    {
      id: "department",
      name: t("table.department"),
      render: (user) => (
        <Text>
          {typeof user.department_name === "string"
            ? user.department_name
            : user.department_name?.[lang] || "- - -"}
        </Text>
      ),
    },
    {
      id: "performance",
      name: t("table.performance"),
      render: (user) => (
        <VStack align={"start"} gap={2}>
          <Text>
            {t("table.avg_response")} {user?.performance?.avg_response_time || "0"}{" "}
          </Text>
          <Text>
            {t("table.completed_tickets")} {user?.performance?.completed_tickets || "0"}
          </Text>
        </VStack>
      ),
    },
    {
      id: "status",
      name: t("table.status"),
      render: (user) => {
        const statusKey = (statusMap[user.status] || "").toLowerCase();
        return (
          <Badge
            colorPalette={statusColorMap[user.status] || "gray"}
            variant="subtle"
            rounded="lg"
            px={3}
            py={0.5}>
            {t(`status.${statusKey}`, { defaultValue: statusMap[user.status] })}
          </Badge>
        );
      },
    },
    {
      id: "site",
      name: t("table.site"),
      render: (user) => <Text>{user.current_site?.name || "_ _ _"}</Text>,
    },
    {
      id: "actions",
      name: t("table.action"),
      props: {
        textAlign: "center",
      },
      render: (user) => (
        <Flex justify={"center"} gap={2}>
          {checkPermission("users.view_details") && (
            <Button aria-label={a11yLabel("view")}
              onClick={() => navigate(`/users/${user.id}`)}
              variant="outline"
              size="sm"
              _hover={{ bg: "gray.200" }}>
              <Icon as={LuEye} />
            </Button>
          )}

          {checkPermission("users.edit") && (
            <Button aria-label={a11yLabel("edit")}
              variant="outline"
              colorPalette="blue"
              size="sm"
              _hover={{ bg: "gray.200" }}
              onClick={() => {
                navigate(`/users/${user.id}/edit_user`);
              }}>
              <Icon as={LuPencil} />
            </Button>
          )}

          {checkPermission("users.delete") && (
            <Button aria-label={a11yLabel("delete")}
              variant="outline"
              colorPalette="red"
              size="sm"
              _hover={{ bg: "gray.200" }}
              onClick={() => {
                setSelectedUser(user);
                setIsOpen(true);
              }}>
              <Icon as={LuTrash2} />
            </Button>
          )}
        </Flex>
      ),
    },
  ];

  const [isOpen, setIsOpen] = useState(false);
  const [selectedUser, setSelectedUser] = useState<UsersType | null>(null);
  const { mutate: deleteUser, isPending } = useDeleteUser();
  function handleDeleteUser() {
    if (selectedUser) {
      deleteUser(selectedUser.id, {
        onSuccess: () => {
          setIsOpen(false);
          setSelectedUser(null);
        },
      });
    }
  }

  return (
    <>
      <BaseDialog
        title={t("delete_user.title", { defaultValue: "Delete User" })}
        description={t("delete_user.description", {
          defaultValue: "This action cannot be undone.",
        })}
        open={isOpen}
        onOpenChange={() => setIsOpen(false)}>
        <VStack>
          <Text mb="2">
            {t("delete_user.confirmation_prefix", {
              defaultValue: "Are you sure you want to delete",
            })}{" "}
            <Badge colorPalette="red">{selectedUser?.full_name}</Badge>?{" "}
            {t("delete_user.confirmation_suffix", {
              defaultValue: "This will remove it from the system.",
            })}
          </Text>
          <Flex w="full" gap="2" justify="flex-end">
            <Button
              disabled={isPending}
              size="sm"
              onClick={() => setIsOpen(false)}
              variant={"outline"}>
              {t("actions.cancel", { defaultValue: "Cancel" })}
            </Button>
            <Button
              size="sm"
              onClick={() => handleDeleteUser()}
              disabled={isPending}
              colorPalette="red">
              {isPending ? (
                <BaseLoader />
              ) : (
                t("actions.delete", { defaultValue: "Delete" })
              )}
            </Button>
          </Flex>
        </VStack>
      </BaseDialog>
      <BaseTable<UsersType>
        columns={columns}
        items={users}
        isLoading={isLoading}
        tableHeadingSlot={tableHeadingSlot}
        length={length || 0}
        pageSize={per_page || 10}
        page={page || 1}
        onPageChange={onPageChange}
        onChangePageSize={onPageSizeChange}
        onSearch={onSearch}
        hideSearch={true}
      />
    </>
  );
}
