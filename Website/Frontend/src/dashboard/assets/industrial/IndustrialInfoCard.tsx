// V7 / CAFM Industrial (S1): industrial card on the asset details page.
// Shown only for industrial assets; a facility asset's page is unchanged.
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Badge, HStack, SimpleGrid, Text, VStack } from "@chakra-ui/react";
import { LuFactory } from "react-icons/lu";
import { Link } from "react-router";
import { useTranslation } from "react-i18next";
import type { AssetsType } from "../types/assets.types";
import {
  ASSET_DOMAIN,
  INDUSTRIAL_LEVEL,
  type IndustrialAssetBrief,
} from "./industrial.types";

const levelKey: Record<number, string> = {
  [INDUSTRIAL_LEVEL.MACHINE]: "industrial.level_machine",
  [INDUSTRIAL_LEVEL.UNIT]: "industrial.level_unit",
  [INDUSTRIAL_LEVEL.COMPONENT]: "industrial.level_component",
};

export default function IndustrialInfoCard({ asset }: { asset: AssetsType }) {
  const { t, i18n } = useTranslation("assets");
  const lang = (i18n.language || "en") as "en" | "ar";

  if (asset.asset_domain !== ASSET_DOMAIN.INDUSTRIAL) return null;

  const name = (a?: { name: { en: string; ar: string } } | null) =>
    a ? a.name?.[lang] || a.name?.en : "";
  const level = asset.industrial_level ?? 0;
  const line = asset.production_line;
  const assetLink = (a: IndustrialAssetBrief) => (
    <Link to={`/assets/${a.id}`}>
      <Text as="span" color="blue.600" fontWeight="medium" fontSize="sm">
        {name(a)} · {a.serial_number}
      </Text>
    </Link>
  );

  const items: { label: string; value: React.ReactNode }[] = [
    { label: t("industrial.level"), value: t(levelKey[level] ?? "") || "- - -" },
    { label: t("industrial.asset_code"), value: asset.asset_code || "- - -" },
    {
      label: t("industrial.criticality"),
      value: asset.criticality ? (
        <Badge colorPalette={asset.criticality === "A" ? "red" : asset.criticality === "B" ? "orange" : "gray"}>
          {t(`industrial.criticality_${asset.criticality.toLowerCase()}`)}
        </Badge>
      ) : (
        "- - -"
      ),
    },
    {
      label: t("industrial.line"),
      value: line ? (
        <Link to={`/production-lines/${line.id}`}>
          <Text as="span" color="blue.600" fontWeight="medium" fontSize="sm">
            {`${name(line)}${line.code ? ` (${line.code})` : ""}`}
          </Text>
        </Link>
      ) : (
        "- - -"
      ),
    },
    { label: t("industrial.area"), value: asset.line_area || "- - -" },
  ];
  if (level === INDUSTRIAL_LEVEL.MACHINE) {
    items.push({ label: t("industrial.position"), value: asset.line_position ?? "- - -" });
  } else {
    items.push({ label: t("industrial.parent"), value: asset.parent ? assetLink(asset.parent) : "- - -" });
    if (asset.machine && asset.machine.id !== asset.parent?.id) {
      items.push({ label: t("industrial.machine"), value: assetLink(asset.machine) });
    }
  }

  return (
    <BaseCard
      titleProps={{ display: "flex", alignItems: "center", gap: "2" }}
      title={
        <>
          <LuFactory /> {t("industrial.industrial_information")}
        </>
      }>
      <VStack alignItems="stretch" gap="4" pt="4">
        <SimpleGrid columns={{ base: 1, md: 2 }} gap="4">
          {items.map((item) => (
            <VStack key={item.label} alignItems="stretch" gap="1">
              <Text fontSize="xs" fontWeight="bold" color="gray.500">
                {item.label}
              </Text>
              <HStack bg="gray.50" p="3" rounded="md" color="gray.800" fontSize="sm" fontWeight="medium">
                {item.value}
              </HStack>
            </VStack>
          ))}
        </SimpleGrid>

        {level !== INDUSTRIAL_LEVEL.COMPONENT && (
          <VStack alignItems="stretch" gap="1">
            <Text fontSize="xs" fontWeight="bold" color="gray.500">
              {t("industrial.children")} ({asset.children?.length ?? 0})
            </Text>
            {asset.children && asset.children.length > 0 ? (
              <VStack alignItems="stretch" gap="1" bg="gray.50" p="3" rounded="md">
                {asset.children.map((c) => (
                  <HStack key={c.id} justify="space-between">
                    {assetLink(c)}
                    <Badge variant="subtle">{t(levelKey[c.industrial_level ?? 0] ?? "")}</Badge>
                  </HStack>
                ))}
              </VStack>
            ) : (
              <Text fontSize="sm" color="gray.500" bg="gray.50" p="3" rounded="md">
                {t("industrial.no_children")}
              </Text>
            )}
          </VStack>
        )}
      </VStack>
    </BaseCard>
  );
}
