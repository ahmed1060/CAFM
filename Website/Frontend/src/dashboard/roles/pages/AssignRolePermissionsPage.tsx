import RecordHistory from "@/dashboard/activityLog/components/RecordHistory";
import { useRoleLabel } from "@/core/hooks/useRoleLabel";
import type { TFunction } from "i18next";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Badge,
  Box,
  Button,
  Checkbox,
  Container,
  Field,
  HStack,
  IconButton,
  Popover,
  Portal,
  SimpleGrid,
  Text,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { memo, useCallback, useMemo, useState } from "react";
import { useLocation, useNavigate, useParams } from "react-router";
import { useTranslation } from "react-i18next";
import { LuArrowLeft, LuCircleHelp } from "react-icons/lu";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import {
  useGetPermissions,
  useGetRolePermissions,
  useGetRoles,
} from "../hooks/rolesQueries";
import { useAssignRolePermissions } from "../hooks/rolesMutations";
import type { Permission, Role } from "../types/roles.types";

type ApiListBody<T> = { data: T };

function humanizeSegment(segment: string) {
  return segment.replace(/_/g, " ").replace(/\b\w/g, (ch) => ch.toUpperCase());
}

function humanizeDottedPath(path: string) {
  return path.split(".").map(humanizeSegment).join(" · ");
}

/** Readable label from `name` (e.g. `assets.view_list`). */
function formatPermissionLabel(name: string) {
  const trimmed = name.trim();
  if (!trimmed.includes(".")) {
    return humanizeSegment(trimmed);
  }
  const parts = trimmed.split(".");
  const action = parts.pop()!;
  const scope = parts.join(".");
  if (!scope) return humanizeSegment(action);
  return `${humanizeDottedPath(scope)} · ${humanizeSegment(action)}`;
}

/** The names are in roles.json; a permission that is not there yet is shown from its own name. */
function formatGroupHeading(group: string, t: TFunction<"roles">) {
  const name = (group || "other").trim();
  return t(`permission_groups.${name}`, { defaultValue: humanizeSegment(name) });
}

/** Shorter row label when permissions are already under a group card (drops `group.` prefix). */
function formatPermissionLabelWithinGroup(p: Permission, t: TFunction<"roles">) {
  return t(`permission_names.${p.name.trim()}`, { defaultValue: labelFromName(p) });
}

function labelFromName(p: Permission) {
  const g = (p.group || "").trim();
  const name = p.name.trim();
  if (g && name.startsWith(`${g}.`)) {
    const rest = name.slice(g.length + 1);
    return formatPermissionLabel(rest);
  }
  return formatPermissionLabel(name);
}

function groupPermissions(items: Permission[], t: TFunction<"roles">) {
  const map = new Map<string, Permission[]>();
  for (const p of items) {
    const key = p.group || "other";
    const list = map.get(key) ?? [];
    list.push(p);
    map.set(key, list);
  }
  for (const list of map.values()) {
    list.sort((a, b) =>
      formatPermissionLabelWithinGroup(a, t).localeCompare(
        formatPermissionLabelWithinGroup(b, t),
        undefined,
        { sensitivity: "base" },
      ),
    );
  }
  return [...map.entries()].sort(([a], [b]) =>
    formatGroupHeading(a, t).localeCompare(formatGroupHeading(b, t), undefined, {
      sensitivity: "base",
    }),
  );
}

function countSelectedInGroup(
  permissionNames: string[],
  selected: Set<string>,
) {
  return permissionNames.reduce(
    (n, name) => n + (selected.has(name) ? 1 : 0),
    0,
  );
}

function groupSelectionKey(permissionNames: string[], selected: Set<string>) {
  const picked = permissionNames.filter((n) => selected.has(n)).sort();
  return JSON.stringify(picked);
}

const PermissionGroupSection = memo(function PermissionGroupSection({
  groupHeading,
  badgeText,
  items,
  permissionNames,
  groupSelectionKey,
  canSync,
  ofRole,
  toggleGroupLabel,
  onToggleGroup,
  onTogglePermission,
  rowLabels,
}: {
  groupHeading: string;
  badgeText: string;
  items: Permission[];
  permissionNames: string[];
  groupSelectionKey: string;
  canSync: boolean;
  ofRole: ReadonlySet<string>;
  toggleGroupLabel: string;
  onToggleGroup: (names: string[], checked: boolean) => void;
  onTogglePermission: (permissionName: string, checked: boolean) => void;
  rowLabels: ReadonlyMap<string, string>;
}) {
  const selectedInGroup = useMemo(() => {
    if (!groupSelectionKey || groupSelectionKey === "[]") {
      return new Set<string>();
    }
    try {
      const parsed = JSON.parse(groupSelectionKey) as unknown;
      if (!Array.isArray(parsed)) return new Set<string>();
      return new Set(parsed.filter((x): x is string => typeof x === "string"));
    } catch {
      return new Set<string>();
    }
  }, [groupSelectionKey]);

  const allOn =
    permissionNames.length > 0 &&
    permissionNames.every((n) => selectedInGroup.has(n));
  const someOn = permissionNames.some((n) => selectedInGroup.has(n));

  return (
    <BaseCard
      title={
        <HStack justify="space-between" gap={3} flexWrap="wrap">
          <Text as="span" fontSize="lg" fontWeight="semibold">
            {groupHeading}
          </Text>
          <Badge variant="subtle" colorPalette="brand">
            {badgeText}
          </Badge>
        </HStack>
      }>
      <VStack align="stretch" gap={4}>
        <HStack justify="flex-end">
          <Checkbox.Root
            size="sm"
            checked={allOn ? true : someOn ? "indeterminate" : false}
            onCheckedChange={(e) => {
              const on = e.checked === true || e.checked === "indeterminate";
              onToggleGroup(permissionNames, on);
            }}
            disabled={!canSync}>
            <Checkbox.HiddenInput />
            <Checkbox.Control />
            <Checkbox.Label fontSize="sm" color="fg.muted">
              {toggleGroupLabel}
            </Checkbox.Label>
          </Checkbox.Root>
        </HStack>

        <SimpleGrid columns={{ base: 1, md: 2, xl: 3 }} gap={3}>
          {items.map((p) => (
            <PermissionRow
              key={p.name}
              permissionName={p.name}
              label={rowLabels.get(p.name) ?? p.name}
              groupHeading={groupHeading}
              checked={selectedInGroup.has(p.name)}
              disabled={!canSync || ofRole.has(p.name)}
              fromRole={ofRole.has(p.name)}
              onToggle={onTogglePermission}
            />
          ))}
        </SimpleGrid>
      </VStack>
    </BaseCard>
  );
});

/** The "?" beside a permission: what it opens, and what it needs with it. A click, so it works on a phone too. */
function PermissionHelp({ permissionName, label, groupHeading }: { permissionName: string; label: string; groupHeading: string }) {
  const { t } = useTranslation("roles");
  const help = t(`permission_help.${permissionName.trim()}`, { defaultValue: "" });
  // A permission that is not in roles.json yet has no "?" rather than an empty one.
  if (!help) return null;
  return (
    <Popover.Root lazyMount unmountOnExit positioning={{ placement: "top" }}>
      <Popover.Trigger asChild>
        <IconButton
          aria-label={t("assign.help_label", { name: `${groupHeading}: ${label}` })}
          variant="ghost"
          size="xs"
          color="fg.muted"
          flexShrink={0}
          my={-1}>
          <LuCircleHelp />
        </IconButton>
      </Popover.Trigger>
      <Portal>
        <Popover.Positioner>
          <Popover.Content maxW="xs">
            <Popover.Arrow />
            <Popover.Body p={3}>
              <Popover.Title fontWeight="semibold" fontSize="sm" mb={1}>
                {label}
              </Popover.Title>
              <Text fontSize="sm">{help}</Text>
            </Popover.Body>
          </Popover.Content>
        </Popover.Positioner>
      </Portal>
    </Popover.Root>
  );
}

const PermissionRow = memo(function PermissionRow({
  permissionName,
  label,
  groupHeading,
  checked,
  disabled,
  fromRole,
  onToggle,
}: {
  permissionName: string;
  label: string;
  groupHeading: string;
  checked: boolean;
  disabled: boolean;
  fromRole: boolean;
  onToggle: (permissionName: string, checked: boolean) => void;
}) {
  const { t } = useTranslation("roles");
  return (
    <HStack
      align="flex-start"
      gap={1}
      borderWidth="1px"
      borderRadius="lg"
      borderColor={checked ? "blue.400" : "border"}
      bg={checked ? { base: "blue.50", _dark: "blue.950" } : "bg"}
      px={3}
      py={2.5}
      _hover={{ borderColor: "blue.300" }}>
      <Checkbox.Root
        checked={checked}
        onCheckedChange={(e) => onToggle(permissionName, !!e.checked)}
        disabled={disabled}
        alignItems="flex-start"
        flex="1"
        minW={0}
        gap={3}>
        <Checkbox.HiddenInput />
        <Checkbox.Control mt={0.5} flexShrink={0} />
        <Checkbox.Label>
          <Text
            fontSize="sm"
            fontWeight="medium"
            lineHeight="short"
            wordBreak="break-word"
            title={permissionName}>
            {label}
          </Text>
          {fromRole && (
            <Text fontSize="xs" color="fg.muted">
              {t("user.from_role")}
            </Text>
          )}
        </Checkbox.Label>
      </Checkbox.Root>
      <PermissionHelp permissionName={permissionName} label={label} groupHeading={groupHeading} />
    </HStack>
  );
});

const NONE: string[] = [];

/** The list of permissions with its boxes: a role's, or one person's on top of their role (`ofRole`, step 5.4). */
export function AssignPermissionsPanel({
  allPermissions,
  initialNames,
  ofRole = NONE,
  askReason = false,
  canSync,
  onSave,
  isSaving,
  onCancel,
}: {
  allPermissions: Permission[];
  initialNames: string[];
  /** Given by the role: ticked, and not to be changed here. */
  ofRole?: string[];
  askReason?: boolean;
  canSync: boolean;
  onSave: (permissionNames: string[], reason: string) => void;
  isSaving: boolean;
  onCancel: () => void;
}) {
  const { t } = useTranslation("roles");
  const [selected, setSelected] = useState(() => new Set([...initialNames, ...ofRole]));
  const [reason, setReason] = useState("");
  const roleNames = useMemo(() => new Set(ofRole), [ofRole]);
  const chosen = [...selected].filter((name) => !roleNames.has(name));
  const changed = chosen.length !== initialNames.length || initialNames.some((name) => !selected.has(name));

  const grouped = useMemo(
    () => groupPermissions(allPermissions, t),
    [allPermissions, t],
  );

  const visibleNames = useMemo(
    () => grouped.flatMap(([, items]) => items.map((p) => p.name)),
    [grouped],
  );

  const rowLabels = useMemo(() => {
    const m = new Map<string, string>();
    for (const p of allPermissions) {
      m.set(p.name, formatPermissionLabelWithinGroup(p, t));
    }
    return m;
  }, [allPermissions, t]);

  const toggle = useCallback((permissionName: string, checked: boolean) => {
    setSelected((prev) => {
      const next = new Set(prev);
      if (checked) next.add(permissionName);
      else next.delete(permissionName);
      return next;
    });
  }, []);

  const toggleGroup = useCallback((names: string[], checked: boolean) => {
    setSelected((prev) => {
      const next = new Set(prev);
      for (const name of names) {
        if (roleNames.has(name)) continue;
        if (checked) next.add(name);
        else next.delete(name);
      }
      return next;
    });
  }, [roleNames]);

  const totalAssignable = allPermissions.length;
  const selectedCount = selected.size;

  const allVisibleOn =
    visibleNames.length > 0 && visibleNames.every((n) => selected.has(n));
  const someVisibleOn = visibleNames.some((n) => selected.has(n));

  if (grouped.length === 0) {
    return (
      <BaseCard>
        <Text textAlign="center" color="fg.muted" py={6}>
          {t("assign.no_permissions")}
        </Text>
      </BaseCard>
    );
  }

  return (
    <VStack align="stretch" gap={6}>
      <BaseCard>
        <VStack align="stretch" gap={4}>
          <Box>
            <Text fontSize="xs" fontWeight="medium" color="fg.muted" mb={1.5}>
              {t("assign.selection_label")}
            </Text>
            <HStack flexWrap="wrap" gap={2} align="center">
              <Text fontSize="lg" fontWeight="semibold" letterSpacing="tight">
                {askReason
                  ? t("user.summary", { extra: chosen.length, role: roleNames.size })
                  : t("assign.summary", { selected: selectedCount, total: totalAssignable })}
              </Text>
              <Badge variant="subtle" colorPalette="gray">
                {t("assign.sections_count", { count: grouped.length })}
              </Badge>
            </HStack>
          </Box>

          {/* Everything at once is not for one person. */}
          {!askReason && (
            <HStack justify="flex-start" flexWrap="wrap" gap={3} pt={1}>
              <Checkbox.Root
                size="sm"
                checked={
                  allVisibleOn ? true : someVisibleOn ? "indeterminate" : false
                }
                onCheckedChange={(e) => {
                  const on = e.checked === true || e.checked === "indeterminate";
                  toggleGroup(visibleNames, on);
                }}
                disabled={!canSync || visibleNames.length === 0}>
                <Checkbox.HiddenInput />
                <Checkbox.Control />
                <Checkbox.Label fontSize="sm" color="fg.muted">
                  {t("assign.toggle_all_visible")}
                </Checkbox.Label>
              </Checkbox.Root>
            </HStack>
          )}

          {askReason && (
            <Field.Root required>
              <Field.Label>
                {t("user.reason")}
                <Field.RequiredIndicator />
              </Field.Label>
              <Textarea
                value={reason}
                maxLength={500}
                rows={2}
                placeholder={t("user.reason_placeholder")}
                onChange={(event) => setReason(event.target.value)}
              />
            </Field.Root>
          )}

          <HStack
            justify="flex-end"
            flexWrap="wrap"
            gap={2}
            pt={1}
            borderTopWidth="1px"
            borderColor="border">
            <Button variant="outline" onClick={onCancel}>
              {t("assign.cancel")}
            </Button>
            <Button
              bg="brand.600"
              onClick={() => onSave(chosen, reason.trim())}
              loading={isSaving}
              disabled={!canSync || (askReason && (!changed || !reason.trim()))}>
              {t("assign.save")}
            </Button>
          </HStack>
        </VStack>
      </BaseCard>

      <VStack align="stretch" gap={5}>
        {grouped.map(([groupKey, items]) => {
          const permissionNames = items.map((p) => p.name);
          const groupSelected = countSelectedInGroup(permissionNames, selected);
          const selKey = groupSelectionKey(permissionNames, selected);
          return (
            <PermissionGroupSection
              key={groupKey}
              groupHeading={formatGroupHeading(groupKey, t)}
              badgeText={t("assign.group_summary", {
                selected: groupSelected,
                total: items.length,
              })}
              items={items}
              permissionNames={permissionNames}
              groupSelectionKey={selKey}
              canSync={canSync}
              ofRole={roleNames}
              toggleGroupLabel={t("assign.toggle_group")}
              onToggleGroup={toggleGroup}
              onTogglePermission={toggle}
              rowLabels={rowLabels}
            />
          );
        })}
      </VStack>
    </VStack>
  );
}

export default function AssignRolePermissionsPage() {
  const { t } = useTranslation("roles");
  const { roleId } = useParams<{ roleId: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const stateName = (location.state as { roleName?: string } | null)?.roleName;

  const { data: rolesRes, isFetching: rolesLoading } = useGetRoles();
  const roles = useMemo(
    () => (rolesRes?.data as ApiListBody<Role[]> | undefined)?.data ?? [],
    [rolesRes?.data],
  );

  const role = useMemo(
    () => roles.find((r) => String(r.id) === String(roleId)),
    [roles, roleId],
  );
  const roleLabel = useRoleLabel();
  const roleName = role?.name ?? stateName ?? roleId;

  const { data: permsRes, isFetching: allPermsLoading } = useGetPermissions();
  const allPermissions = useMemo(
    () => (permsRes?.data as ApiListBody<Permission[]> | undefined)?.data ?? [],
    [permsRes?.data],
  );

  const {
    data: rolePermsRes,
    isFetching: rolePermsLoading,
    dataUpdatedAt,
  } = useGetRolePermissions(roleId);

  const initialPermissionNames = useMemo(() => {
    const list = (rolePermsRes?.data as ApiListBody<Permission[]> | undefined)
      ?.data;
    return list?.map((p) => p.name) ?? [];
  }, [rolePermsRes?.data]);

  const assignMutation = useAssignRolePermissions(roleId);

  const rolesReady = !rolesLoading && roles.length > 0;
  const invalidRole =
    rolesReady && !roles.some((r) => String(r.id) === String(roleId));
  const canSync = Boolean(role?.can_sync_permissions);

  const isLoading = rolesLoading || allPermsLoading || rolePermsLoading;

  const handleSave = (permissionNames: string[]) => {
    if (!roleId || !canSync) return;
    assignMutation.mutate({ permission_names: permissionNames });
  };

  const backButton = (
    <Button
      variant="ghost"
      size="sm"
      alignSelf="flex-start"
      color="fg.muted"
      onClick={() => navigate("/roles")}>
      <HStack gap={1}>
        <LuArrowLeft className="rtl-flip" />
        <Text as="span">{t("assign.back")}</Text>
      </HStack>
    </Button>
  );

  if (!roleId) {
    return null;
  }

  if (invalidRole) {
    return (
      <Container maxW="container.xl" py={{ base: 4, md: 8 }}>
        <VStack gap={6} align="stretch">
          {backButton}
          <TopBar
            title={t("assign.not_found_title")}
            description={t("assign.not_found_description")}
          />
        </VStack>
      </Container>
    );
  }

  if (rolesReady && role && !canSync) {
    return (
      <Container maxW="container.xl" py={{ base: 4, md: 8 }}>
        <VStack gap={6} align="stretch">
          {backButton}
          <TopBar
            title={t("assign.title", { role: roleLabel(roleName) })}
            description={t("assign.description_readonly")}
          />
          <BaseCard>
            <Text fontSize="sm" color="fg.muted" lineHeight="tall">
              {t("assign.readonly_notice")}
            </Text>
          </BaseCard>
        </VStack>
      </Container>
    );
  }

  return (
    <Container maxW="container.xl" py={{ base: 4, md: 8 }}>
      <VStack gap={6} align="stretch">
        {backButton}
        <TopBar
          title={t("assign.title", { role: roleLabel(roleName) })}
          description={t("assign.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />

        {isLoading ? (
          <BaseLoader minH="280px" w="full" />
        ) : (
          <AssignPermissionsPanel
            key={`${roleId}-${dataUpdatedAt}`}
            allPermissions={allPermissions}
            initialNames={initialPermissionNames}
            canSync={canSync}
            onSave={handleSave}
            isSaving={assignMutation.isPending}
            onCancel={() => navigate("/roles")}
          />
        )}
        <RecordHistory record="Role" id={roleId} />
      </VStack>
    </Container>
  );
}
