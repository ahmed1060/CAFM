import { Badge, Box, Button, HStack, Icon, IconButton, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuChevronDown, LuChevronRight, LuPlus } from "react-icons/lu";
import { a11yLabel } from "@/core/utils/a11y";
import ActionButtons from "../ActionButtons";
import type { CategoryLevel, CategoryNode } from "./categoryNodes";

export type CategoryAction = "add" | "edit" | "delete";

interface CategoryTreeRowProps {
  node: CategoryNode;
  /** Ids that are open. While searching, every row is open. */
  openIds: Set<number>;
  allOpen: boolean;
  /** Without it the row is read only (settings.manage_categories). */
  canManage: boolean;
  onToggle: (id: number) => void;
  onAction: (action: CategoryAction, node: CategoryNode) => void;
}

const childrenLabel: Record<CategoryLevel, "hierarchy.subcategories" | "hierarchy.types" | null> = {
  1: "hierarchy.subcategories",
  2: "hierarchy.types",
  3: null,
};

/** One row of the tree and, when it is open, the rows under it. */
export default function CategoryTreeRow({ node, openIds, allOpen, canManage, onToggle, onAction }: CategoryTreeRowProps) {
  const { t, i18n } = useTranslation("settings");
  const { item, level, children } = node;
  const name = item.name[i18n.language as "ar" | "en"] || item.name.en;
  const countLabel = childrenLabel[level];
  const count = (level === 1 ? item.sub_categories_count : item.types_count) ?? children.length;
  const isOpen = allOpen || openIds.has(item.id);
  const hasChildren = children.length > 0;

  return (
    <Box as="li" listStyleType="none">
      <HStack
        justify="space-between"
        gap={3}
        py={2}
        ps={{ base: `${level - 0.5}rem`, md: `${level * 2 - 1.5}rem` }}
        pe={2}
        borderBottomWidth="1px"
        borderColor="border.muted"
        _hover={{ bg: "bg.subtle" }}>
        <HStack gap={2} minW={0}>
          {level < 3 && (
            <IconButton
              size="xs"
              variant="ghost"
              aria-label={`${a11yLabel(isOpen ? "collapse" : "expand")}: ${name}`}
              aria-expanded={isOpen}
              visibility={hasChildren ? "visible" : "hidden"}
              disabled={allOpen}
              onClick={() => onToggle(item.id)}>
              {isOpen ? <LuChevronDown /> : <Icon as={LuChevronRight} _rtl={{ transform: "rotate(180deg)" }} />}
            </IconButton>
          )}
          <Text
            fontSize="sm"
            fontWeight={level === 1 ? "bold" : level === 2 ? "semibold" : "normal"}
            ps={level === 3 ? 10 : 0}
            truncate>
            {name}
          </Text>
          {countLabel && (
            <Badge variant="outline" size="sm" flexShrink={0}>
              {count} {t(countLabel)}
            </Badge>
          )}
        </HStack>

        <HStack gap={1} flexShrink={0}>
          {canManage && level < 3 && (
            <Button
              size="xs"
              variant="ghost"
              colorPalette="brand"
              aria-label={`${t(level === 1 ? "actions.add_subcategory" : "actions.add_type")}: ${name}`}
              onClick={() => onAction("add", node)}>
              <LuPlus />
              <Text as="span" display={{ base: "none", md: "inline" }}>
                {t(level === 1 ? "actions.add_subcategory" : "actions.add_type")}
              </Text>
            </Button>
          )}
          <ActionButtons
            name={name}
            onEdit={canManage ? { onClick: () => onAction("edit", node) } : undefined}
            onDelete={canManage ? { onClick: () => onAction("delete", node) } : undefined}
          />
        </HStack>
      </HStack>

      {isOpen && hasChildren && (
        <Box as="ul" m={0} p={0}>
          {children.map((child) => (
            <CategoryTreeRow
              key={child.item.id}
              node={child}
              openIds={openIds}
              allOpen={allOpen}
              canManage={canManage}
              onToggle={onToggle}
              onAction={onAction}
            />
          ))}
        </Box>
      )}
    </Box>
  );
}
