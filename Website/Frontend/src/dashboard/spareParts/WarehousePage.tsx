// V7 warehouse, part 2 (step 5.1): one site's warehouse. The stock (count, receive, history), the
// approved parts waiting to be handed out, and the parts that may come back. Behind warehouse.view;
// what a user may change comes from warehouse.count / warehouse.move and from each part's `can`.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Container, HStack, Heading, Tabs, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuPackageCheck, LuPackageOpen, LuWarehouse } from "react-icons/lu";
import WarehouseCounter from "./WarehouseCounter";
import WarehouseStock from "./WarehouseStock";
import { useGetWarehouseSites } from "./warehouse.hooks";

export default function WarehousePage() {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";
  const { data, isLoading } = useGetWarehouseSites();
  const sites = data?.data?.data ?? [];
  const [picked, setPicked] = useState<string | null>(null);
  // Most keepers have one site: it needs no choosing.
  const siteId = picked ?? (sites.length === 1 ? String(sites[0].id) : null);

  return (
    <Container py="6">
      <VStack alignItems="stretch" gap="4">
        <HStack justify="space-between" flexWrap="wrap" gap="2">
          <VStack alignItems="start" gap="1">
            <Heading as="h1" size="lg">{t("warehouse.title")}</Heading>
            <Text color="gray.600" fontSize="sm">{t("warehouse.description")}</Text>
          </VStack>
          <BaseSelect w="260px" label={t("spare_parts.site")} placeholder={t("spare_parts.pick_site")} loading={isLoading}
            options={sites.map((site) => ({ label: site.name?.[lang] || site.name?.en || String(site.id), value: String(site.id) }))}
            value={siteId ? [siteId] : []}
            onValueChange={(e) => setPicked(e.value[0] ? String(e.value[0]) : null)} />
        </HStack>

        <BaseCard w="full">
          {!siteId ? (
            isLoading ? null : (
              <Text color="gray.500" textAlign="center" py="6">
                {sites.length === 0 ? t("warehouse.no_sites") : t("spare_parts.stock_needs_site")}
              </Text>
            )
          ) : (
            // A new site starts every tab again: its search, page and open form belong to the old one.
            <Tabs.Root key={siteId} defaultValue="to_issue" lazyMount unmountOnExit>
              <Tabs.List>
                <Tabs.Trigger value="to_issue"><LuPackageOpen /> {t("warehouse.tabs.to_issue")}</Tabs.Trigger>
                <Tabs.Trigger value="stock"><LuWarehouse /> {t("warehouse.tabs.stock")}</Tabs.Trigger>
                <Tabs.Trigger value="to_return"><LuPackageCheck /> {t("warehouse.tabs.to_return")}</Tabs.Trigger>
              </Tabs.List>
              <Tabs.Content value="to_issue"><WarehouseCounter siteId={siteId} state="to_issue" /></Tabs.Content>
              <Tabs.Content value="stock"><WarehouseStock siteId={siteId} /></Tabs.Content>
              <Tabs.Content value="to_return"><WarehouseCounter siteId={siteId} state="to_return" /></Tabs.Content>
            </Tabs.Root>
          )}
        </BaseCard>
      </VStack>
    </Container>
  );
}
