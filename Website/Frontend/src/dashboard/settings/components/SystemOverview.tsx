import BasicCard from "@/core/components/ui/cards/BasicCard";
import { useGetDepartments } from "@/dashboard/users/hooks/departmentsQueries";
import { GridItem, SimpleGrid } from "@chakra-ui/react";

import { useTranslation } from "react-i18next";
import { useGetCategories } from "../hooks/settingsQueries";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

export default function SystemOverview() {
  const { t } = useTranslation("settings");
  const { checkPermission } = usePermissions();

  const { data: dapartments, isLoading: isLoadingDepartments } =
    useGetDepartments({
      enabled: checkPermission("departments.view_list"),
    });
  const { data: categories, isLoading: categoriesLoading } = useGetCategories({
    level: 1,
  });
  const { data: subCategories, isLoading: subCategoriesLoading } =
    useGetCategories({
      level: 2,
    });
  const { data: categoriesTypes, isLoading: categoriesTypesLoading } =
    useGetCategories({
      level: 3,
    });

  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 3,
        xl: 4,
      }}
      gap={4}
      w="full"
      pt="4">
      <GridItem>
        <BasicCard
          title={t("overview.total_categories")}
          valueColors="black"
          value={categories?.length.toString() || "0"}
          isLoading={categoriesLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.total_subcategories")}
          valueColors="blue.500"
          value={subCategories?.length.toString() || "0"}
          isLoading={subCategoriesLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.total_types")}
          valueColors="brand.500"
          value={categoriesTypes?.length.toString() || "0"}
          isLoading={categoriesTypesLoading}
        />
      </GridItem>

      <PermissionGuard permission="departments.view_list">
        <GridItem>
          <BasicCard
            title={t("overview.total_departments")}
            valueColors="green.500"
            value={dapartments?.length.toString() || "0"}
            isLoading={isLoadingDepartments}
          />
        </GridItem>
      </PermissionGuard>
    </SimpleGrid>
  );
}
