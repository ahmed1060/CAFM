import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { Box, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import AssetHierarchy from "@/dashboard/settings/components/AssetCategoriesHierarchy/AssetHierarchy";
import AddCategory from "@/dashboard/settings/components/AdditionButtonsBar/AddCategory";
import AddSubcategory from "@/dashboard/settings/components/AdditionButtonsBar/AddSubcategory";
import AddCategoryType from "@/dashboard/settings/components/AdditionButtonsBar/AddCategoryType";
import { useGetCategories } from "@/dashboard/settings/hooks/settingsQueries";
import { useEffect } from "react";

interface AssetStructureStepProps {
  onUpdate?: (cat: number, sub: number, typ: number) => void;
}

export default function AssetStructureStep({ onUpdate }: AssetStructureStepProps) {
  const { t } = useTranslation("settings");
  
  // Fetch counts (this is a bit heavy but works for onboarding)
  const { data: categories } = useGetCategories({ level: 1 });
  const { data: subcategories } = useGetCategories({ level: 2 });
  const { data: types } = useGetCategories({ level: 3 });

  useEffect(() => {
    onUpdate?.(
      categories?.length || 0,
      subcategories?.length || 0,
      types?.length || 0
    );
  }, [categories, subcategories, types, onUpdate]);

  return (
    <VStack align="stretch" gap={4}>
      <Text fontWeight="semibold">{t("hierarchy.title", "Asset Hierarchy")}</Text>
      
      <HStack>
        <PermissionGuard permission="settings.manage_categories">
          <AddCategory />
          <AddSubcategory />
          <AddCategoryType />
        </PermissionGuard>
      </HStack>

      <Box border="1px solid" borderColor="border" borderRadius="md" p={2} maxH="400px" overflowY="auto">
        <AssetHierarchy />
      </Box>

      <VStack align="start" fontSize="xs" color="gray.500">
        <Text>• {t("onboarding:asset_hierarchy.cat_count")}: {categories?.length || 0}</Text>
        <Text>• {t("onboarding:asset_hierarchy.sub_count")}: {subcategories?.length || 0}</Text>
        <Text>• {t("onboarding:asset_hierarchy.type_count")}: {types?.length || 0}</Text>
      </VStack>
    </VStack>
  );
}
