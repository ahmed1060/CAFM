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

function UserDepartments() {
  const { t } = useTranslation("settings");
  const currentLanguage = i18n.language;
  const { checkPermission } = usePermissions();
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
    <PermissionGuard permission="departments.view_details">
      <BaseCard
        mt={4}
        title={
          <HStack>
            <Icon as={LuUsersRound} size="md" color="brand.500" />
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
              <HStack gap={3} pl={1}>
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
                  {department.name[currentLanguage as keyof LocalizedText]}
                </Text>
                <Badge variant="outline">
                  {`${department.users_count || 0} ${
                    (department.users_count ?? 0) <= 1
                      ? t("departments.user")
                      : t("departments.users")
                  }`}
                </Badge>
              </HStack>

              <ActionButtons
                onEdit={{
                  onClick: () => {
                    setSelectedDepartment(department);
                  },
                }}
                onDelete={{
                  onClick: () => {
                    setDeptToDelete(department);
                  },
                }}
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
