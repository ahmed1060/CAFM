import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import { Badge, Box, Button, Checkbox, HStack, Icon, IconButton, Text, VStack } from "@chakra-ui/react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuChevronDown, LuChevronRight, LuNetwork } from "react-icons/lu";
import sitesApi from "../../api/sites.api";
import { useGetSiteAssetCategories } from "../../hooks/siteAssetCategoriesQuery";
import { childrenOf, tickState, toggleBranch, type SiteCategoryOffering } from "../../utils/categoryTree";

/**
 * Which asset categories, sub categories and types this site uses (CC-27). New assets,
 * checklists and work permits at the site can only use the ones ticked here.
 */
export default function SiteAssetCategoriesCard({ siteId }: { siteId: string | number }) {
  const { t } = useTranslation("sites");
  const { data, isLoading } = useGetSiteAssetCategories(siteId);

  return (
    <BaseCard
      title={
        <HStack>
          <Icon as={LuNetwork} color="purple.500" />
          <Text>{t("settings.asset_categories.title")}</Text>
        </HStack>
      }
      description={t("settings.asset_categories.description")}>
      {isLoading || !data ? (
        <BaseLoader minH="120px" w="full" />
      ) : (
        <SiteAssetCategoriesForm
          key={data.map((c) => `${c.id}:${c.offered ? 1 : 0}`).join(",")}
          siteId={siteId}
          rows={data}
        />
      )}
    </BaseCard>
  );
}

function SiteAssetCategoriesForm({ siteId, rows }: { siteId: string | number; rows: SiteCategoryOffering[] }) {
  const { t } = useTranslation("sites");
  const { checkPermission } = usePermissions();
  const canEdit = checkPermission("sites.edit");
  const queryClient = useQueryClient();
  const [selected, setSelected] = useState<number[]>(() => rows.filter((c) => c.offered).map((c) => c.id));

  const { mutate, isPending } = useMutation({
    mutationFn: (ids: number[]) => sitesApi.put(`/${siteId}/asset-categories`, { asset_category_ids: ids }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["site-asset-categories", String(siteId)] });
      queryClient.invalidateQueries({ queryKey: ["asset-categories"] });
    },
  });

  if (rows.length === 0) {
    return (
      <Text fontSize="sm" color="fg.muted">
        {t("settings.asset_categories.none")}
      </Text>
    );
  }

  const changed = rows.some((c) => c.offered !== selected.includes(c.id));

  return (
    <VStack alignItems="stretch" gap={3}>
      <Box maxH="420px" overflowY="auto">
        {childrenOf(rows, null).map((category) => (
          <CategoryBranch
            key={category.id}
            category={category}
            rows={rows}
            selected={selected}
            disabled={!canEdit || isPending}
            onToggle={(id, on) => setSelected((current) => toggleBranch(rows, current, id, on))}
          />
        ))}
      </Box>
      {selected.length === 0 && (
        <Text fontSize="xs" color="fg.warning">
          {t("settings.asset_categories.none_selected")}
        </Text>
      )}
      {canEdit && (
        <Button
          type="button"
          size="sm"
          alignSelf="flex-end"
          disabled={!changed || isPending}
          loading={isPending}
          onClick={() => mutate(selected)}>
          {t("settings.asset_categories.save")}
        </Button>
      )}
    </VStack>
  );
}

interface CategoryBranchProps {
  category: SiteCategoryOffering;
  rows: SiteCategoryOffering[];
  selected: number[];
  disabled: boolean;
  onToggle: (id: number, on: boolean) => void;
}

function CategoryBranch({ category, rows, selected, disabled, onToggle }: CategoryBranchProps) {
  const { t, i18n } = useTranslation("sites");
  const [open, setOpen] = useState(false);
  const children = childrenOf(rows, category.id);
  const state = tickState(rows, selected, category.id);
  const name = category.name?.[i18n.language as "en" | "ar"] || category.name?.en || `#${category.id}`;

  return (
    <Box>
      <HStack gap={1} py={1}>
        {children.length > 0 ? (
          <IconButton
            type="button"
            size="2xs"
            variant="ghost"
            aria-expanded={open}
            aria-label={t(open ? "settings.asset_categories.collapse" : "settings.asset_categories.expand", { name })}
            onClick={() => setOpen((value) => !value)}>
            {open ? <LuChevronDown /> : <Icon as={LuChevronRight} _rtl={{ transform: "rotate(180deg)" }} />}
          </IconButton>
        ) : (
          <Box w="6" flexShrink={0} />
        )}
        <Checkbox.Root
          disabled={disabled}
          checked={state === "all" ? true : state === "some" ? "indeterminate" : false}
          onCheckedChange={() => onToggle(category.id, state !== "all")}>
          <Checkbox.HiddenInput />
          <Checkbox.Control />
          <Checkbox.Label>
            <HStack gap={2}>
              <Text>{name}</Text>
              {category.code && <Badge variant="subtle">{category.code}</Badge>}
            </HStack>
          </Checkbox.Label>
        </Checkbox.Root>
      </HStack>
      {open && (
        <Box ps={6}>
          {children.map((child) => (
            <CategoryBranch
              key={child.id}
              category={child}
              rows={rows}
              selected={selected}
              disabled={disabled}
              onToggle={onToggle}
            />
          ))}
        </Box>
      )}
    </Box>
  );
}
