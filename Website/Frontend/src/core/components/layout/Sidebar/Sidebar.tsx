import { useTranslation } from "react-i18next";
import {
  Box,
  Button,
  HStack,
  Heading,
  Icon,
  Image,
  Text,
  VStack,
  chakra,
  useBreakpointValue,
} from "@chakra-ui/react";
import { useSlotRecipe } from "@chakra-ui/react";
import { NavLink, type NavLinkProps } from "react-router";
import type { Permission } from "@/core/permissions/permissions.generated";
import LanguageSwitcher from "../../ui/LanguageSwitcher";
import useSidebarItems from "@/core/hooks/useSidebarItems";
import { UserInfo } from "../UserInfo/userInfo";
import {
  useLogoutMutation,
  useUserQuery,
} from "@/dashboard/auth/hooks/auth.hooks";
import { LuLogOut } from "react-icons/lu";
import type { UserResponse } from "@/dashboard/auth/types/auth.types";
import { FaArrowRight } from "react-icons/fa";
import { useEffect, useRef, useState } from "react";
import { IoClose } from "react-icons/io5";
import logo from "@/assets/logo.png";
import { a11yLabel } from "@/core/utils/a11y";

export interface NavItem {
  id: string;
  path: string;
  label: string;
  icon: React.ReactNode;
  active?: boolean;
  linkProps?: Omit<NavLinkProps, "to" | "mask">;
  permission?: Permission;
}

interface SidebarProps {
  title?: string;
  navItems?: NavItem[];
  userName?: string;
  theme?: "light" | "dark";
}

const StyledNavLink = chakra(NavLink);

function Sidebar({ title = "Tameer", theme = "light" }: SidebarProps) {
  const { t } = useTranslation();
  const sidebar = useSlotRecipe({ key: "sidebar" });
  const { itemsList } = useSidebarItems();
  const { data: user } = useUserQuery();
  const userData = (user as UserResponse | undefined)?.data;
  const { mutate: logout, isPending } = useLogoutMutation();
  const styles = sidebar({ theme });
  const [isSidebarOpen, setIsSidebarOpen] = useState(false);

  const isMobile = useBreakpointValue({
    base: true,
    lg: false,
  });
  const openButton = useRef<HTMLButtonElement>(null);
  const closeButton = useRef<HTMLButtonElement>(null);
  // While the menu covers the page, only the menu can be scrolled, reached with Tab and read out.
  useEffect(() => {
    if (!isMobile || !isSidebarOpen) return;
    const opener = openButton.current;
    const page = document.getElementById("main");
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape") setIsSidebarOpen(false);
    };
    document.body.style.overflow = "hidden";
    page?.setAttribute("inert", "");
    document.addEventListener("keydown", onKeyDown);
    closeButton.current?.focus();

    return () => {
      document.body.style.overflow = "";
      page?.removeAttribute("inert");
      document.removeEventListener("keydown", onKeyDown);
      opener?.focus();
    };
  }, [isSidebarOpen, isMobile]);

  return (
    <>
      <Button aria-label={a11yLabel("open_menu")}
        ref={openButton}
        aria-expanded={isSidebarOpen}
        aria-controls="sidebar"
        display={{ base: "flex", lg: "none" }}
        pos="fixed"
        top="50%"
        insetStart="10px"
        zIndex="1000"
        variant="outline"
        bg="blue.100"
        onClick={() => setIsSidebarOpen(!isSidebarOpen)}>
        <FaArrowRight className="rtl-flip" />
      </Button>
      <Box
        as="aside"
        id="sidebar"
        css={styles.container}
        minW={"xs"}
        display={"flex"}
        className={isSidebarOpen ? "open" : "closed"}>
        <HStack
          p="4"
          justify={"space-between"}
          borderBottomWidth="1px"
          borderColor="gray.200">
          <HStack gap={3}>
            <Image src={logo} alt="" w="50px" h="50px" objectFit="contain" />
            <VStack alignItems="start" gap="0">
              <Heading fontSize="lg" fontWeight="bold">
                {title}
              </Heading>

              <Text
                color="gray.500"
                fontSize="xs"
                fontWeight="semibold"
                textTransform={"capitalize"}>
                {userData?.role
                  ? t(`role_panel.${userData.role}`, { defaultValue: userData.role.split("_").join(" ") })
                  : ""}
              </Text>
            </VStack>
          </HStack>

          <Button aria-label={a11yLabel("close")}
            ref={closeButton}
            display={{ base: "flex", lg: "none" }}
            variant="subtle"
            colorPalette="red"
            onClick={() => setIsSidebarOpen(!isSidebarOpen)}>
            <IoClose />
          </Button>
        </HStack>

        <Box as="nav" aria-label={a11yLabel("main_menu")} css={styles.nav}>
          <Box pb={"4"}>
            <LanguageSwitcher />
          </Box>
          {itemsList.map((item) => (
            <StyledNavLink
              key={item.id}
              css={styles.navItem}
              to={`/${item.path}`}
              onClick={() => setIsSidebarOpen(false)}
              {...item.linkProps}>
              <Box color={"gray.600"} fontSize={"xl"}>
                {item.icon}
              </Box>
              <Text fontSize="sm" fontWeight={"medium"}>
                {item.label}
              </Text>
            </StyledNavLink>
          ))}
        </Box>
        <Box css={styles.footer}>
          <UserInfo
            name={userData?.full_name || ""}
            email={userData?.email || ""}
            role={
              userData?.first_name || "" + " " + userData?.middle_name || ""
            }
          />
        </Box>
        <Box p="4" pt="1">
          <Button
            variant="surface"
            w="full"
            colorPalette="red"
            size="sm"
            onClick={() => logout()}
            disabled={isPending}>
            <HStack align="center" justify="center">
              <Text>{t("actions.logout")}</Text>
              <Icon as={LuLogOut} />
            </HStack>
          </Button>
        </Box>
      </Box>
    </>
  );
}
export default Sidebar;
