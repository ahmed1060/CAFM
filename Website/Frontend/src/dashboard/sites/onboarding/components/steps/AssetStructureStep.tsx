import { Box, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import CategoryTree from "@/dashboard/settings/components/AssetCategories/CategoryTree";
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
      <Text fontWeight="semibold">{t("tabs.asset_categories")}</Text>

      <Box border="1px solid" borderColor="border" borderRadius="md" maxH="400px" overflowY="auto">
        <CategoryTree />
      </Box>

      <VStack align="start" fontSize="xs" color="gray.500">
        <Text>• {t("onboarding:asset_hierarchy.cat_count")}: {categories?.length || 0}</Text>
        <Text>• {t("onboarding:asset_hierarchy.sub_count")}: {subcategories?.length || 0}</Text>
        <Text>• {t("onboarding:asset_hierarchy.type_count")}: {types?.length || 0}</Text>
      </VStack>
    </VStack>
  );
}
