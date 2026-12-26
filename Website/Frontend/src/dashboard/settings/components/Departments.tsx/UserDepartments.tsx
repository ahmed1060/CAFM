import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Badge, Flex, HStack, Icon, Text } from "@chakra-ui/react";
import { LuUsersRound } from "react-icons/lu";
import ActionButtons from "../AssetCategoriesHierarchy/ActionButtons";
import { useGetDepartments } from "@/dashboard/users/hooks/departmentsQueries";
import type {
  DepartmentsTypes,
  LocalizedText,
} from "@/dashboard/users/types/users.types";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import EditDepartment from "./EditDepartment";
import DeleteDepartment from "./DeleteDepartment";
import i18n from "@/core/lib/i18n";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { useDepartmentCompanies } from "../DepartmentSettings/useDepartmentCompanies";

function UserDepartments() {
  const { t } = useTranslation("settings");
  const currentLanguage = i18n.language;
  const { checkPermission } = usePermissions();
  const { isSuperAdmin, companyName } = useDepartmentCompanies();
  const canEdit = checkPermission("departments.edit");
  const canDelete = checkPermission("departments.delete");
  const [selectedDepartment, setSelectedDepartment] =
    useState<DepartmentsTypes | null>(null);

  const [deptToDelete, setDeptToDelete] = useState<DepartmentsTypes | null>(
    null,
  );
  const { data: dapartments, isLoading } = useGetDepartments({
    enabled: checkPermission("departments.view_list"),
  });
  return isLoading ? (
    <BaseLoader minH="200px" w="full" />
  ) : (
    <PermissionGuard permission="departments.view_list">
      <BaseCard
        mt={4}
        title={
          <HStack>
            <Icon as={LuUsersRound} size="md" color="brand.700" />
            <Text fontSize="md">{t("departments.title")}</Text>
          </HStack>
        }>
        <VirtualizedList
          items={dapartments || []}
          height={400}
          itemHeight={20}
          renderItem={(department: DepartmentsTypes) => (
            <HStack
              key={department.id}
              alignItems={"center"}
              justifyContent={"space-between"}
              w={"full"}
              bg="gray.50"
              p={3}
              mt={3}
              rounded="md">
              <HStack gap={3} ps={1} flexWrap="wrap" minW={0}>
                <Flex
                  rounded="full"
                  bg="brand.200"
                  w="10"
                  h="10"
                  align="center"
                  justify="center">
                  <Icon as={LuUsersRound} size="sm" color="green.600" />
                </Flex>
                <Text fontWeight="semibold" fontSize="sm" color="gray.800">
                  {department.name[currentLanguage as keyof LocalizedText] || department.name.en}
                </Text>
                {department.code && (
                  <Badge variant="subtle" colorPalette="gray">
                    {department.code}
                  </Badge>
                )}
                <Badge variant="outline">
                  {`${department.users_count || 0} ${
                    (department.users_count ?? 0) <= 1
                      ? t("departments.user")
                      : t("departments.users")
                  }`}
                </Badge>
                {department.active === false && (
                  <Badge variant="subtle" colorPalette="orange">
                    {t("departments.inactive")}
                  </Badge>
                )}
                {isSuperAdmin && department.company_id != null && (
                  <Text fontSize="xs" color="fg.muted">
                    {companyName(department.company_id) ?? `#${department.company_id}`}
                  </Text>
                )}
              </HStack>

              <ActionButtons
                onEdit={
                  canEdit
                    ? { onClick: () => setSelectedDepartment(department) }
                    : undefined
                }
                onDelete={
                  canDelete
                    ? { onClick: () => setDeptToDelete(department) }
                    : undefined
                }
              />
            </HStack>
          )}
        />

        <EditDepartment
          isOpen={!!selectedDepartment}
          setIsOpen={(open) => !open && setSelectedDepartment(null)}
          department={selectedDepartment}
        />

        <DeleteDepartment
          isOpen={!!deptToDelete}
          setIsOpen={(open) => !open && setDeptToDelete(null)}
          department={deptToDelete}
        />
      </BaseCard>
    </PermissionGuard>
  );
}

export default UserDepartments;
