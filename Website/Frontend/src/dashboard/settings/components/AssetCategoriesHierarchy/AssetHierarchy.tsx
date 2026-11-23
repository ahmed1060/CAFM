import BaseCard from "@/core/components/ui/cards/BaseCard";
import { HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuFolderTree } from "react-icons/lu";
import CategoryRow from "./CategoryRow";
import { useTranslation } from "react-i18next";
import { useGetCategories } from "../../hooks/settingsQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { VirtualizedList } from "@/core/utils/VirtualizedList";

export default function AssetHierarchy() {
  const { t } = useTranslation("settings");
  const { data: categories, isLoading } = useGetCategories({ level: 1 });

  return (
    <BaseCard
      mt={4}
      title={
        <HStack justify="space-between" align="center">
          <VStack align="start" gap="0">
            <HStack>
              <Icon as={LuFolderTree} size="md" color="brand.500" />
              <Text fontSize="md">{t("hierarchy.title")}</Text>
            </HStack>
            <Text fontSize="xs" color="gray.500">
              {t("hierarchy.description")}
            </Text>
          </VStack>
        </HStack>
      }>
      <VStack gap="4" align="stretch" pt={4}>
        {isLoading ? (
          <BaseLoader minH="150px" />
        ) : (
          <VirtualizedList
            items={categories || []}
            height={350}
            itemHeight={20}
            renderItem={(category) => (
              <CategoryRow key={category.id} category={category} />
            )}
          />
        )}
      </VStack>
    </BaseCard>
  );
}
