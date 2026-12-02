
import os
import re

from pathlib import Path

import mysql.connector


BASE_DIR = Path(__file__).resolve().parent.parent


# Establish database connection
def get_connection():

    return mysql.connector.connect(
        host=os.getenv("FW_DB_HOST", "127.0.0.1"),
        port=int(os.getenv("FW_DB_PORT", "3306")),
        user=os.getenv("FW_DB_USER", "root"),
        password=os.getenv("FW_DB_PASSWORD", ""),
        database=os.getenv("FW_DB_NAME", "stocknear"),
        connection_timeout=10
    )


# Retrieve available products with photographs
def get_image_products():

    connection = get_connection()
    cursor = None

    try:

        cursor = connection.cursor(dictionary=True)

        sql = """
            SELECT
                i.id AS inventory_id,
                p.id AS product_id,
                p.name AS product_name,
                p.gender,
                c.name AS category_name,
                i.image_path,
                i.price,
                i.quantity,
                i.sizes,
                i.colors,
                s.id AS shop_id,
                s.name AS shop_name,
                s.address,
                s.area,
                s.city,
                s.phone,
                s.maps_link,
                s.latitude,
                s.longitude

            FROM inventory i

            JOIN products p
                ON i.product_id = p.id

            JOIN categories c
                ON p.category_id = c.id

            JOIN shops s
                ON i.shop_id = s.id

            WHERE s.is_approved = 1
            AND i.in_stock = 1
            AND i.quantity > 0
            AND i.image_path IS NOT NULL
            AND i.image_path != ''

            ORDER BY i.id ASC
        """

        cursor.execute(sql)

        products = cursor.fetchall()

        valid_products = []

        # Validate stored image paths
        for product in products:

            relative_path = product["image_path"]

            if not re.fullmatch(
                r"uploads/products/[a-f0-9]{32}\.jpg",
                relative_path
            ):

                print(
                    "Skipping invalid image path:",
                    product["inventory_id"]
                )

                continue

            full_path = BASE_DIR / relative_path

            if not full_path.is_file():

                print(
                    "Skipping missing image:",
                    relative_path
                )

                continue

            product["absolute_image_path"] = str(
                full_path
            )

            valid_products.append(product)

        return valid_products

    finally:

        if cursor is not None:
            cursor.close()

        connection.close()


# Test database connection
if __name__ == "__main__":

    try:

        print("=" * 50)
        print("FindWear - Python Database Test")
        print("=" * 50)

        connection = get_connection()

        print("\nDatabase connected successfully.")

        print("Database:", connection.database)

        connection.close()

        products = get_image_products()

        print(
            "\nAvailable inventory images:",
            len(products)
        )

        for product in products:

            print("-" * 50)

            print(
                "Inventory ID:",
                product["inventory_id"]
            )

            print(
                "Product:",
                product["product_name"]
            )

            print(
                "Shop:",
                product["shop_name"]
            )

            print(
                "Price: Rs.",
                product["price"]
            )

            print(
                "Image:",
                product["image_path"]
            )

        print("\nDATABASE TEST COMPLETED SUCCESSFULLY")

    except Exception as error:

        print("\nDatabase test failed.")

        print("Error:", error)

        raise SystemExit(1)
