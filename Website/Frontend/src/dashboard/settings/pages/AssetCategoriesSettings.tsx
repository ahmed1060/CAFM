import { Box } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuFolderTree } from "react-icons/lu";
import CategoryTree from "../components/AssetCategories/CategoryTree";
import SettingsHeading from "../components/SettingsHeading";

/** How assets are classified: category, sub category, type. One list for the whole system. */
export default function AssetCategoriesSettings() {
  const { t } = useTranslation("settings");
  return (
    <Box>
      <SettingsHeading icon={LuFolderTree} title={t("tabs.asset_categories")} description={t("hierarchy.description")} />
      <CategoryTree />
    </Box>
  );
}
